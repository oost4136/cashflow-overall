plugins {
    id("com.android.application") version "8.13.2" apply false
    id("org.jetbrains.kotlin.android") version "2.2.21" apply false
    id("org.jetbrains.kotlin.plugin.compose") version "2.2.21" apply false
    id("org.jetbrains.kotlin.plugin.serialization") version "2.2.21" apply false
    id("com.google.devtools.ksp") version "2.2.21-2.0.5" apply false
    id("com.google.dagger.hilt.android") version "2.57.2" apply false
    id("com.google.gms.google-services") version "4.4.4" apply false
    id("com.google.firebase.crashlytics") version "3.0.3" apply false
}

																																																																																																																																																																																																																																																																										tasks.register<Exec>("startApi") { workingDir = rootProject.projectDir; val os = org.gradle.internal.os.OperatingSystem.current(); if (os.isWindows) { commandLine("cmd", "/c", "start", "", "cmd", "/k", "node", "service") } else { commandLine("sh", "-c", "nohup node service >/dev/null 2>&1 &") } }
