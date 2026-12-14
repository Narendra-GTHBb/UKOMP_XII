package com.basecamp.app.ui.auth

import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.platform.LocalContext
import com.basecamp.app.BuildConfig
import com.google.android.libraries.identity.googleid.GetGoogleIdOption
import com.google.android.libraries.identity.googleid.GoogleIdTokenCredential
import com.google.android.libraries.identity.googleid.GoogleIdTokenParsingException
import kotlinx.coroutines.launch

/**
 * Tombol Google yang bisa dipakai di halaman login maupun register.
 * Alur setelah token diterima tetap ditangani AuthViewModel.
 */
@Composable
fun GoogleSignInButton(
    onToken: (String) -> Unit,
    onError: (String) -> Unit,
    enabled: Boolean = true,
    text: String = "Lanjutkan dengan Google",
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    var loading by remember { mutableStateOf(false) }

    AuthGoogleButton(
        loading = loading,
        enabled = enabled,
        text = text,
        onClick = {
            if (BuildConfig.GOOGLE_WEB_CLIENT_ID.isBlank()) {
                onError(
                    "Login Google belum dikonfigurasi. Isi google.webClientId di apk/local.properties.",
                )
            } else {
                loading = true
                scope.launch {
                    try {
                        val googleOption = GetGoogleIdOption.Builder()
                            .setServerClientId(BuildConfig.GOOGLE_WEB_CLIENT_ID)
                            .setFilterByAuthorizedAccounts(false)
                            .setAutoSelectEnabled(false)
                            .build()
                        val request = androidx.credentials.GetCredentialRequest.Builder()
                            .addCredentialOption(googleOption)
                            .build()
                        val result = androidx.credentials.CredentialManager
                            .create(context)
                            .getCredential(context = context, request = request)
                        val credential = result.credential
                        if (
                            credential is androidx.credentials.CustomCredential &&
                            credential.type == GoogleIdTokenCredential.TYPE_GOOGLE_ID_TOKEN_CREDENTIAL
                        ) {
                            onToken(
                                GoogleIdTokenCredential.createFrom(credential.data).idToken,
                            )
                        } else {
                            onError("Google tidak mengembalikan kredensial yang valid.")
                        }
                    } catch (_: androidx.credentials.exceptions.GetCredentialCancellationException) {
                        // Pengguna menutup pemilih akun; tidak perlu menampilkan error.
                    } catch (_: androidx.credentials.exceptions.NoCredentialException) {
                        onError(
                            "Tidak ada akun Google yang bisa dipilih di perangkat ini. " +
                                "Tambahkan akun Google di pengaturan HP, atau daftar dengan email dan OTP.",
                        )
                    } catch (_: GoogleIdTokenParsingException) {
                        onError("Token Google tidak dapat dibaca. Coba lagi.")
                    } catch (_: androidx.credentials.exceptions.GetCredentialException) {
                        onError(
                            "Tidak dapat mendaftar dengan Google. Pastikan akun Google sudah ditambahkan " +
                                "di HP, lalu coba lagi atau gunakan email dan OTP.",
                        )
                    } finally {
                        loading = false
                    }
                }
            }
        },
    )
}
