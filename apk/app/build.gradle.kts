import java.util.Properties

val localProperties = Properties().apply {
    val file = rootProject.file("local.properties")
    if (file.exists()) {
        file.inputStream().use(::load)
    }
}

fun localProperty(name: String): String? =
    localProperties.getProperty(name)?.takeIf { it.isNotBlank() }

fun configuredProperty(name: String): String? =
    (project.findProperty(name) as String?)?.takeIf { it.isNotBlank() } ?: localProperty(name)

// Nilai konfigurasi tidak boleh mengandung kutip/backslash.
fun buildConfigString(value: String): String = "\"$value\""

// Debug boleh memakai HTTP ke emulator/LAN. Release WAJIB HTTPS.
val debugApiBaseUrl = configuredProperty("opentrip.api.baseUrl") ?: "http://10.0.2.2:8765/api/"
val releaseApiBaseUrl = configuredProperty("opentrip.api.baseUrl.release")
    ?: configuredProperty("opentrip.api.baseUrl")
val releaseApiBaseUrlIsExplicit = releaseApiBaseUrl != null

// Signing release sepenuhnya opsional dan TIDAK disimpan di source control.
val releaseStoreFile = configuredProperty("opentrip.release.storeFile")
val releaseStorePassword = configuredProperty("opentrip.release.storePassword")
val releaseKeyAlias = configuredProperty("opentrip.release.keyAlias")
val releaseKeyPassword = configuredProperty("opentrip.release.keyPassword")
val hasReleaseSigning = listOf(
    releaseStoreFile,
    releaseStorePassword,
    releaseKeyAlias,
    releaseKeyPassword,
).all { !it.isNullOrBlank() }

plugins {
    alias(libs.plugins.android.application)
    alias(libs.plugins.kotlin.android)
    alias(libs.plugins.kotlin.compose)
}

android {
    namespace = "com.basecamp.app"
    compileSdk = 36

    defaultConfig {
        applicationId = "com.basecamp.app"
        minSdk = 24
        targetSdk = 36
        versionCode = 1
        versionName = "1.0"

        testInstrumentationRunner = "androidx.test.runner.AndroidJUnitRunner"

        // Emulator -> host machine. Ganti ke IP LAN untuk HP fisik.
        buildConfigField(
            "String",
            "API_BASE_URL",
            buildConfigString(debugApiBaseUrl),
        )
        buildConfigField(
            "String",
            "MIDTRANS_CLIENT_KEY",
            buildConfigString(configuredProperty("midtrans.clientKey") ?: ""),
        )
        buildConfigField(
            "String",
            "GOOGLE_WEB_CLIENT_ID",
            buildConfigString(configuredProperty("google.webClientId") ?: ""),
        )
        buildConfigField(
            "String",
            "TURNSTILE_SITE_KEY",
            buildConfigString(configuredProperty("turnstile.siteKey") ?: ""),
        )
        buildConfigField(
            "String",
            "TURNSTILE_HOST",
            buildConfigString(configuredProperty("turnstile.host") ?: "tripwise.local"),
        )
        // Hanya debug yang boleh cleartext; release tetap false.
        manifestPlaceholders["usesCleartextTraffic"] = "false"
    }

    signingConfigs {
        if (hasReleaseSigning) {
            create("release") {
                storeFile = file(releaseStoreFile!!)
                storePassword = releaseStorePassword
                keyAlias = releaseKeyAlias
                keyPassword = releaseKeyPassword
            }
        }
    }

    buildTypes {
        debug {
            manifestPlaceholders["usesCleartextTraffic"] = "true"
        }
        release {
            isMinifyEnabled = false
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro"
            )

            buildConfigField(
                "String",
                "API_BASE_URL",
                buildConfigString(releaseApiBaseUrl ?: "https://api.tripwise.example/api/"),
            )

            if (hasReleaseSigning) {
                signingConfig = signingConfigs.getByName("release")
            }
        }
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_11
        targetCompatibility = JavaVersion.VERSION_11
    }

    kotlinOptions {
        jvmTarget = "11"
    }

    buildFeatures {
        compose = true
        buildConfig = true
    }
}

// Gagal lebih awal saat tugas release diminta tanpa konfigurasi produksi yang aman.
gradle.taskGraph.whenReady {
    val debugRequested = allTasks.any {
        it.name.contains("Debug", ignoreCase = true) &&
            !it.name.contains("Release", ignoreCase = true)
    }
    if (debugRequested) {
        logger.lifecycle("OpenTrip API_BASE_URL (debug): $debugApiBaseUrl")
    }

    val releaseRequested = allTasks.any { it.name.contains("Release", ignoreCase = true) }
    if (!releaseRequested) {
        return@whenReady
    }

    if (!releaseApiBaseUrlIsExplicit) {
        throw GradleException(
            "Build release membutuhkan URL HTTPS. Set opentrip.api.baseUrl.release " +
                "di local.properties atau -Popentrip.api.baseUrl=https://domain/api/."
        )
    }

    val url = releaseApiBaseUrl!!
    if (!url.startsWith("https://") || !url.endsWith("/")) {
        throw GradleException("API base URL release harus HTTPS dan diakhiri '/': $url")
    }

    if (!hasReleaseSigning) {
        logger.warn(
            "PERINGATAN: signing release belum dikonfigurasi. APK release akan UNSIGNED " +
                "dan tidak layak didistribusikan."
        )
    }
}

dependencies {
    implementation(libs.androidx.core.ktx)
    implementation(libs.material)
    implementation(libs.androidx.lifecycle.runtime.ktx)
    implementation(libs.androidx.lifecycle.viewmodel.compose)
    implementation(libs.androidx.lifecycle.runtime.compose)
    implementation(libs.androidx.activity.compose)
    implementation(libs.androidx.credentials)
    implementation(libs.androidx.credentials.play.services.auth)
    implementation(libs.googleid)

    implementation(platform(libs.androidx.compose.bom))
    implementation(libs.androidx.ui)
    implementation(libs.androidx.ui.graphics)
    implementation(libs.androidx.ui.tooling.preview)
    implementation(libs.androidx.material3)
    implementation(libs.androidx.material.icons.extended)
    implementation(libs.androidx.navigation.compose)

    implementation(libs.retrofit)
    implementation(libs.retrofit.gson)
    implementation(libs.okhttp.logging)
    implementation(libs.coil.compose)
    implementation(libs.datastore.preferences)
    implementation(libs.coroutines.android)

    // QR e-tiket dirender lokal dari konten teks (tanpa internet).
    implementation(libs.zxing.core)

    testImplementation(libs.junit)
    androidTestImplementation(libs.androidx.junit)
    androidTestImplementation(libs.androidx.espresso.core)
    debugImplementation(libs.androidx.ui.tooling)
}
