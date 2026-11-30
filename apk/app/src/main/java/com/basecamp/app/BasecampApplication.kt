package com.basecamp.app

import android.app.Application
import com.basecamp.app.di.ServiceLocator

class BasecampApplication : Application() {
    override fun onCreate() {
        super.onCreate()
        ServiceLocator.init(this)
    }
}
