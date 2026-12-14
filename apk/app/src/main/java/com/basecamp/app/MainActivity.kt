package com.basecamp.app

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Luggage
import androidx.compose.material.icons.filled.Campaign
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.TravelExplore
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.NavigationBarItemDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.compose.LifecycleEventEffect
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavGraph.Companion.findStartDestination
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import com.basecamp.app.ui.auth.CompleteProfileScreen
import com.basecamp.app.ui.auth.ForgotPasswordScreen
import com.basecamp.app.ui.auth.LoginOtpScreen
import com.basecamp.app.ui.auth.RegisterScreen
import com.basecamp.app.ui.booking.MyTripsScreen
import com.basecamp.app.ui.booking.RegistrationDetailScreen
import com.basecamp.app.ui.booking.RegistrationFormScreen
import com.basecamp.app.ui.catalog.CatalogScreen
import com.basecamp.app.ui.catalog.TripDetailScreen
import com.basecamp.app.ui.payment.PaymentScreen
import com.basecamp.app.ui.announcement.AnnouncementScreen
import com.basecamp.app.ui.profile.ProfileScreen
import com.basecamp.app.ui.splash.SplashScreen
import com.basecamp.app.ui.theme.OceanPrimary
import com.basecamp.app.ui.theme.OpenTripTheme
import com.basecamp.app.viewmodel.AuthViewModel
import com.basecamp.app.viewmodel.AnnouncementViewModel
import com.basecamp.app.viewmodel.RegistrationViewModel
import com.basecamp.app.viewmodel.TripViewModel

object Routes {
    const val SPLASH = "splash"
    const val LOGIN = "login"
    const val REGISTER = "register"
    const val FORGOT_PASSWORD = "forgot-password"
    const val COMPLETE_PROFILE = "complete-profile"
    const val CATALOG = "catalog"
    const val TRIP_DETAIL = "trip/{tripId}"
    const val REGISTRATION_FORM = "register-trip/{tripId}"
    const val MY_TRIPS = "my-trips"
    const val REGISTRATION_DETAIL = "registration-detail/{registrationId}"
    const val PAYMENT = "payment/{registrationId}"
    const val PROFILE = "profile"
    const val ANNOUNCEMENTS = "announcements"

    fun tripDetail(id: Int) = "trip/$id"
    fun registrationForm(id: Int) = "register-trip/$id"
    fun registrationDetail(id: Int) = "registration-detail/$id"
    fun payment(id: Int) = "payment/$id"
}

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        setContent {
            OpenTripTheme {
                Surface(
                    modifier = Modifier.fillMaxSize(),
                    color = MaterialTheme.colorScheme.background,
                ) {
                    OpenTripApp()
                }
            }
        }
    }
}

@Composable
fun OpenTripApp() {
    val navController = rememberNavController()
    val authViewModel: AuthViewModel = viewModel()
    val authState by authViewModel.state.collectAsStateWithLifecycle()

    val navBackStackEntry by navController.currentBackStackEntryAsState()
    val currentRoute = navBackStackEntry?.destination?.route

    // Pengguna yang belum punya sesi tidak boleh masuk ke halaman utama.
    // Splash, login, dan register adalah satu-satunya halaman publik.
    LaunchedEffect(currentRoute, authState.authenticated, authState.profileRequired) {
        val publicRoutes = setOf(Routes.SPLASH, Routes.LOGIN, Routes.REGISTER)

        if (!authState.authenticated && currentRoute != null && currentRoute !in publicRoutes) {
            navController.navigate(Routes.LOGIN) {
                popUpTo(0) { inclusive = true }
                launchSingleTop = true
            }
        } else if (
            authState.authenticated &&
            authState.profileRequired &&
            currentRoute != Routes.COMPLETE_PROFILE &&
            currentRoute != Routes.LOGIN
        ) {
            navController.navigate(Routes.COMPLETE_PROFILE) {
                popUpTo(Routes.CATALOG) { inclusive = false }
                launchSingleTop = true
            }
        }
    }

    val openProfile = {
        if (!authState.authenticated) {
            navController.navigate(Routes.LOGIN) {
                launchSingleTop = true
            }
        } else {
            navController.navigate(Routes.PROFILE) {
                launchSingleTop = true
            }
        }
    }

    // Show Bottom Navigation only on primary tabs
    val showBottomBar = currentRoute in listOf(Routes.CATALOG, Routes.MY_TRIPS, Routes.ANNOUNCEMENTS, Routes.PROFILE)

    Scaffold(
        bottomBar = {
            if (showBottomBar) {
                NavigationBar(
                    containerColor = MaterialTheme.colorScheme.surface,
                ) {
                    NavigationBarItem(
                        icon = { Icon(Icons.Filled.TravelExplore, contentDescription = "Katalog") },
                        label = { Text("Katalog") },
                        selected = currentRoute == Routes.CATALOG,
                        colors = NavigationBarItemDefaults.colors(
                            selectedIconColor = OceanPrimary,
                            selectedTextColor = OceanPrimary,
                            indicatorColor = OceanPrimary.copy(alpha = 0.15f),
                        ),
                        onClick = {
                            navController.navigate(Routes.CATALOG) {
                                popUpTo(navController.graph.findStartDestination().id) {
                                    saveState = true
                                }
                                launchSingleTop = true
                                restoreState = true
                            }
                        },
                    )

                    NavigationBarItem(
                        icon = { Icon(Icons.Filled.Luggage, contentDescription = "Trip Saya") },
                        label = { Text("Trip Saya") },
                        selected = currentRoute == Routes.MY_TRIPS,
                        colors = NavigationBarItemDefaults.colors(
                            selectedIconColor = OceanPrimary,
                            selectedTextColor = OceanPrimary,
                            indicatorColor = OceanPrimary.copy(alpha = 0.15f),
                        ),
                        onClick = {
                            if (!authState.authenticated) {
                                navController.navigate(Routes.LOGIN)
                            } else {
                                navController.navigate(Routes.MY_TRIPS) {
                                    popUpTo(navController.graph.findStartDestination().id) {
                                        saveState = true
                                    }
                                    launchSingleTop = true
                                    restoreState = true
                                }
                            }
                        },
                    )

                    NavigationBarItem(
                        icon = { Icon(Icons.Filled.Campaign, contentDescription = "Pengumuman") },
                        label = { Text("Pengumuman") },
                        selected = currentRoute == Routes.ANNOUNCEMENTS,
                        colors = NavigationBarItemDefaults.colors(
                            selectedIconColor = OceanPrimary,
                            selectedTextColor = OceanPrimary,
                            indicatorColor = OceanPrimary.copy(alpha = 0.15f),
                        ),
                        onClick = {
                            if (!authState.authenticated) {
                                navController.navigate(Routes.LOGIN)
                            } else {
                                navController.navigate(Routes.ANNOUNCEMENTS) {
                                    popUpTo(navController.graph.findStartDestination().id) {
                                        saveState = true
                                    }
                                    launchSingleTop = true
                                    restoreState = true
                                }
                            }
                        },
                    )

                    NavigationBarItem(
                        icon = { Icon(Icons.Filled.Person, contentDescription = "Profil") },
                        label = { Text("Profil") },
                        selected = currentRoute == Routes.PROFILE,
                        colors = NavigationBarItemDefaults.colors(
                            selectedIconColor = OceanPrimary,
                            selectedTextColor = OceanPrimary,
                            indicatorColor = OceanPrimary.copy(alpha = 0.15f),
                        ),
                        onClick = {
                            if (!authState.authenticated) {
                                navController.navigate(Routes.LOGIN)
                            } else {
                                navController.navigate(Routes.PROFILE) {
                                    popUpTo(navController.graph.findStartDestination().id) {
                                        saveState = true
                                    }
                                    launchSingleTop = true
                                    restoreState = true
                                }
                            }
                        },
                    )
                }
            }
        },
    ) { innerPadding ->
        NavHost(
            navController = navController,
            startDestination = Routes.SPLASH,
            modifier = Modifier.padding(innerPadding),
        ) {
            composable(Routes.SPLASH) {
                SplashScreen(
                    onFinished = {
                        authViewModel.restoreSession()
                        val destination = when {
                            !authState.authenticated -> Routes.LOGIN
                            authState.profileRequired -> Routes.COMPLETE_PROFILE
                            else -> Routes.CATALOG
                        }
                        navController.navigate(destination) {
                            popUpTo(Routes.SPLASH) { inclusive = true }
                            launchSingleTop = true
                        }
                    },
                )
            }

            composable(Routes.LOGIN) {
                LaunchedEffect(authState.authenticated, authState.profileRequired, currentRoute) {
                    if (authState.authenticated && currentRoute == Routes.LOGIN) {
                        val destination = if (authState.profileRequired) {
                            Routes.COMPLETE_PROFILE
                        } else {
                            Routes.CATALOG
                        }
                        navController.navigate(destination) {
                            popUpTo(Routes.LOGIN) { inclusive = true }
                            launchSingleTop = true
                        }
                    }
                }
                LoginOtpScreen(
                    loading = authState.loading,
                    error = authState.error,
                    otpSent = authState.otpSent,
                    manualRegistration = authState.manualRegistrationToken != null,
                    emailSubmitted = authState.emailSubmitted,
                    otpNotice = authState.otpNotice,
                    onRequestOtp = { email, password, turnstileToken ->
                        authViewModel.requestOtp(email, password, turnstileToken)
                    },
                    onVerifyOtp = { code -> authViewModel.verifyOtp(code) },
                    onResendOtp = { authViewModel.resendOtp() },
                    onGoogleToken = { token -> authViewModel.loginWithGoogle(token) },
                    onGoogleError = { message -> authViewModel.reportGoogleSignInError(message) },
                    onRegister = {
                        navController.navigate(Routes.REGISTER) {
                            launchSingleTop = true
                        }
                    },
                    onForgotPassword = {
                        authViewModel.openForgotPassword()
                        navController.navigate(Routes.FORGOT_PASSWORD) {
                            launchSingleTop = true
                        }
                    },
                    onChangeEmail = { authViewModel.resetToInputEmail() },
                    onBack = {
                        authViewModel.resetToInputEmail()
                        navController.popBackStack()
                    },
                )
            }

            composable(Routes.FORGOT_PASSWORD) {
                LaunchedEffect(authState.authenticated, authState.profileRequired) {
                    if (authState.authenticated) {
                        val destination = if (authState.profileRequired) {
                            Routes.COMPLETE_PROFILE
                        } else {
                            Routes.CATALOG
                        }
                        navController.navigate(destination) {
                            popUpTo(Routes.LOGIN) { inclusive = true }
                            launchSingleTop = true
                        }
                    }
                }
                ForgotPasswordScreen(
                    step = authState.forgotPasswordStep,
                    email = authState.forgotPasswordEmail,
                    notice = authState.forgotPasswordNotice,
                    loading = authState.loading,
                    error = authState.error,
                    onBack = {
                        if (authState.forgotPasswordStep > 1) {
                            authViewModel.forgotPasswordBack()
                        } else {
                            authViewModel.closeForgotPassword()
                            navController.popBackStack()
                        }
                    },
                    onClose = {
                        authViewModel.closeForgotPassword()
                        navController.popBackStack()
                    },
                    onSubmitEmail = { email -> authViewModel.requestPasswordReset(email) },
                    onVerifyOtp = { code -> authViewModel.verifyPasswordResetOtp(code) },
                    onResendOtp = { authViewModel.resendPasswordResetOtp() },
                    onSubmitPassword = { password, confirmation ->
                        authViewModel.completePasswordReset(password, confirmation)
                    },
                )
            }

            composable(Routes.REGISTER) {
                LaunchedEffect(authState.authenticated, authState.profileRequired) {
                    when {
                        authState.authenticated -> {
                            val destination = if (authState.profileRequired) {
                                Routes.COMPLETE_PROFILE
                            } else {
                                Routes.CATALOG
                            }
                            navController.navigate(destination) {
                                popUpTo(Routes.REGISTER) { inclusive = true }
                                launchSingleTop = true
                            }
                        }
                    }
                }
                RegisterScreen(
                    loading = authState.loading,
                    error = authState.error,
                    onGoogleToken = { token -> authViewModel.loginWithGoogle(token) },
                    onGoogleError = { message -> authViewModel.reportGoogleSignInError(message) },
                    onRegister = { firstName, lastName, email, password, confirmation, turnstileToken ->
                        authViewModel.register(
                            firstName = firstName,
                            lastName = lastName,
                            email = email,
                            password = password,
                            confirmation = confirmation,
                            turnstileToken = turnstileToken,
                        ) {
                            navController.navigate(Routes.LOGIN) {
                                popUpTo(Routes.REGISTER) { inclusive = true }
                                launchSingleTop = true
                            }
                        }
                    },
                    onConsumeError = { authViewModel.consumeError() },
                    onBack = { navController.popBackStack() },
                )
            }

            composable(Routes.COMPLETE_PROFILE) {
                CompleteProfileScreen(
                    user = authState.user,
                    loading = authState.loading,
                    error = authState.error,
                    onSubmit = { firstName, lastName, phone, termsAccepted ->
                        authViewModel.completeProfile(
                            firstName = firstName,
                            lastName = lastName,
                            phone = phone,
                            termsAccepted = termsAccepted,
                        ) {
                            navController.navigate(Routes.CATALOG) {
                                popUpTo(0) { inclusive = true }
                            }
                        }
                    },
                    onConsumeError = { authViewModel.consumeError() },
                    onLogout = {
                        authViewModel.logout {
                            navController.navigate(Routes.LOGIN) {
                                popUpTo(0) { inclusive = true }
                            }
                        }
                    },
                )
            }

            composable(Routes.CATALOG) {
                val tripViewModel: TripViewModel = viewModel()
                val catalogState by tripViewModel.catalog.collectAsStateWithLifecycle()

                // Muat ulang katalog saat layar kembali aktif (mis. setelah admin
                // mempublikasikan trip baru) agar data tidak basi.
                LifecycleEventEffect(Lifecycle.Event.ON_RESUME) {
                    tripViewModel.refreshIfStale()
                }

                CatalogScreen(
                    state = catalogState,
                    userName = authState.user?.name.orEmpty(),
                    isRefreshing = catalogState.isRefreshing,
                    onRefresh = { tripViewModel.refresh() },
                    onProfileClick = openProfile,
                    onCategorySelected = { tripViewModel.selectCategory(it) },
                    onSearchChange = { tripViewModel.updateSearch(it) },
                    onSearchSubmit = { tripViewModel.submitSearch() },
                    onTripClick = { navController.navigate(Routes.tripDetail(it)) },
                    onRetry = { tripViewModel.loadTrips() },
                )
            }

            composable(
                route = Routes.TRIP_DETAIL,
                arguments = listOf(navArgument("tripId") { type = NavType.IntType }),
            ) { entry ->
                val tripId = entry.arguments?.getInt("tripId") ?: 0
                val tripViewModel: TripViewModel = viewModel()
                val detailState by tripViewModel.detail.collectAsStateWithLifecycle()

                LaunchedEffect(tripId) { tripViewModel.loadTripDetail(tripId) }

                TripDetailScreen(
                    state = detailState,
                    onBack = { navController.popBackStack() },
                    onRegisterClick = { id ->
                        if (!authState.authenticated) {
                            navController.navigate(Routes.LOGIN)
                        } else {
                            navController.navigate(Routes.registrationForm(id))
                        }
                    },
                    onRetry = { tripViewModel.loadTripDetail(tripId) },
                )
            }

            composable(
                route = Routes.REGISTRATION_FORM,
                arguments = listOf(navArgument("tripId") { type = NavType.IntType }),
            ) { entry ->
                val tripId = entry.arguments?.getInt("tripId") ?: 0
                val registrationViewModel: RegistrationViewModel = viewModel()
                val formState by registrationViewModel.form.collectAsStateWithLifecycle()
                val tripViewModel: TripViewModel = viewModel()
                val tripDetailState by tripViewModel.detail.collectAsStateWithLifecycle()

                LaunchedEffect(tripId) { tripViewModel.loadTripDetail(tripId) }

                RegistrationFormScreen(
                    tripPackageId = tripId,
                    state = formState,
                    initialName = authState.user?.name.orEmpty(),
                    tripTitle = tripDetailState.trip?.title,
                    tripCoverImage = tripDetailState.trip?.coverImage,
                    tripDepartureDate = tripDetailState.trip?.departureDate,
                    tripReturnDate = tripDetailState.trip?.returnDate,
                    tripPrice = tripDetailState.trip?.price,
                    maxPax = tripDetailState.trip?.availableSlots ?: 6,
                    onBack = { navController.popBackStack() },
                    onSubmit = { tid, name, nik, phone, ename, ephone, paxCount, passengers, onSuccess ->
                        registrationViewModel.submitRegistration(
                            tripPackageId = tid,
                            participantName = name,
                            nik = nik,
                            phone = phone,
                            emergencyName = ename,
                            emergencyPhone = ephone,
                            paxCount = paxCount,
                            passengers = passengers,
                            onSuccess = onSuccess,
                        )
                    },
                    onSuccess = { reg ->
                        navController.navigate(Routes.payment(reg.id)) {
                            popUpTo(Routes.CATALOG)
                        }
                    },
                )
            }

            composable(Routes.ANNOUNCEMENTS) {
                val announcementViewModel: AnnouncementViewModel = viewModel()
                val announcementState by announcementViewModel.state.collectAsStateWithLifecycle()

                LaunchedEffect(Unit) { announcementViewModel.load() }

                AnnouncementScreen(
                    state = announcementState,
                    onRetry = { announcementViewModel.load() },
                    onProfileClick = openProfile,
                )
            }

            composable(Routes.MY_TRIPS) {
                val registrationViewModel: RegistrationViewModel = viewModel()
                val myTripsState by registrationViewModel.myTrips.collectAsStateWithLifecycle()

                LaunchedEffect(Unit) { registrationViewModel.loadMyTrips() }

                MyTripsScreen(
                    state = myTripsState,
                    isRefreshing = myTripsState.isRefreshing,
                    onRefresh = { registrationViewModel.refreshMyTrips() },
                    onRegistrationClick = { navController.navigate(Routes.registrationDetail(it)) },
                    onPayClick = { navController.navigate(Routes.payment(it)) },
                    onExploreClick = { navController.navigate(Routes.CATALOG) },
                    onRetry = { registrationViewModel.loadMyTrips() },
                    onProfileClick = openProfile,
                )
            }

            composable(
                route = Routes.REGISTRATION_DETAIL,
                arguments = listOf(navArgument("registrationId") { type = NavType.IntType }),
            ) { entry ->
                val registrationId = entry.arguments?.getInt("registrationId") ?: 0
                val registrationViewModel: RegistrationViewModel = viewModel()
                val detailState by registrationViewModel.detail.collectAsStateWithLifecycle()

                LaunchedEffect(registrationId) { registrationViewModel.loadDetail(registrationId) }

                RegistrationDetailScreen(
                    state = detailState,
                    onBack = { navController.popBackStack() },
                    onPayClick = { navController.navigate(Routes.payment(it)) },
                    onCheckPayment = { id ->
                        registrationViewModel.checkPayment(id) {}
                    },
                    onCancelClick = { id ->
                        registrationViewModel.cancelRegistration(id) {
                            navController.popBackStack()
                        }
                    },
                    onRetry = { registrationViewModel.loadDetail(registrationId) },
                    onProfileClick = openProfile,
                )
            }

            composable(
                route = Routes.PAYMENT,
                arguments = listOf(navArgument("registrationId") { type = NavType.IntType }),
            ) { entry ->
                val registrationId = entry.arguments?.getInt("registrationId") ?: 0
                PaymentScreen(
                    registrationId = registrationId,
                    onBack = { navController.popBackStack() },
                    onPaid = {
                        navController.navigate(Routes.MY_TRIPS) {
                            popUpTo(Routes.CATALOG)
                        }
                    },
                )
            }

            composable(Routes.PROFILE) {
                ProfileScreen(
                    user = authState.user,
                    loading = authState.loading,
                    error = authState.error,
                    passwordOtpSent = authState.passwordOtpSent,
                    onUpdateProfile = { name, phone, onSuccess ->
                        authViewModel.updateProfile(name, phone, onSuccess)
                    },
                    onRequestPasswordOtp = { authViewModel.requestPasswordOtp() },
                    onUpdatePassword = { code, password, confirmation, onSuccess ->
                        authViewModel.updatePassword(code, password, confirmation, onSuccess)
                    },
                    onResetPasswordFlow = { authViewModel.resetPasswordFlow() },
                    onConsumeError = { authViewModel.consumeError() },
                    onLogout = {
                        authViewModel.logout {
                            navController.navigate(Routes.LOGIN) {
                                popUpTo(0) { inclusive = true }
                            }
                        }
                    },
                )
            }
        }
    }
}
