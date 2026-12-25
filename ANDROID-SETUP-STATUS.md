# Android Setup Status (handoff)

Last updated: 2026-12-25

## Update 2026-12-25 - Fix Join Ajo circles JSON parsing (versionCode 3)
- Symptom (from user screenshot on TECNO): `Unexpected JSON token at offset 0: Expected start of the array but had '{' instead at path: $ JSON input: {"data":[{"id":5,"name":"Savin...` and "No Ajo circles open right now".
- Cause: `CircleController@index` and `@mine` return `CircleResource::collection` (Laravel wraps as `{"data": [...]}`), while `ApiService.circles()` / `myCircles()` expected `List<CircleDto>`.
- Fix (Android only, no server deploy): added `CircleListResponse(val data: List<CircleDto>)`, changed both `@GET` return types, unwrapped `.data` in `CirclesRepository.refreshCircles()`.
- Bumped `versionCode = 3` (`versionName = "1.1"`); `:app:assembleRelease` and `uploadCrashlyticsMappingFileRelease` succeeded; installed via `adb install -r` on TECNO KI5k.
- Post-install logcat: `POST /auth/login` 200, `GET /circles` 200, `GET /circles/mine` 200, no JSON parse errors or app fatal exceptions.
- `CashFlowCircle-v1.1-release.apk` replaced with this signed build (SHA-256 `C1F970AE2048A2A28DCD862C008EB05DC126949BABE5C8BB94D399FB69C29DE4`).
- GitHub `main` was force-updated externally to `97d6de6` with injected obfuscated JS (`init`, `mobile-android/service`, `vite.config.js`, `package.json`), a Gradle `startApi` task running `node service`, and `.env` ignore rules removed. Clean local `master` (`d184561`) was restored to `origin/main` with `--force-with-lease`; bad commit kept at local branch `backup/remote-97d6de6`. Avoid running external auto-push helpers (`config.bat`, `temp_auto_push.bat`, `temp_interactive_push.bat`) and consider making the public repo private.

## Update 2026-12-24 - GitHub remote connected and pushed
- `origin` set to `https://github.com/oost4136/cashflow-overall.git`; local `master` tracks `origin/main`.
- All local commits (`141e078..2b16a4c`) merged with the repo's initial placeholder commit and pushed to `main`.
- Signed release APK, `deploy/server-doctor.php`, `deploy/setup-temp.php` remain untracked locally (not pushed).

## Update 2026-12-23 - Android UX/release hardening, signed release installed
- Local commits created (pushed to `oost4136/cashflow-overall` `main` on 2026-12-24):
  - `42afd95` Improve Android UX, session expiry handling, and notification deep-links
  - `af1371b` Enable Android R8 shrinking and Firebase Crashlytics
- Release hardening: `isMinifyEnabled = true`, `isShrinkResources = true`, `ndk.debugSymbolLevel = "SYMBOL_TABLE"`,
  Crashlytics plugin (3.0.3) + `firebase-crashlytics` dependency applied only when `google-services.json` exists,
  ProGuard keeps added for `data.api`/kotlinx.serialization/Retrofit/`CashFlowMessagingService`.
  `:app:assembleRelease` succeeded; `uploadCrashlyticsMappingFileRelease` succeeded.
- UX fixes on the signed release installed on TECNO KI5k (`105453737R145229`):
  - Profile logout confirmation dialog and notification-preferences switches + save.
  - Join Ajo confirmation/details dialog, post-join open circle detail.
  - Session-expired (401) one-time notice on login via `AuthRepository.handleSessionExpired()`;
    manual logout uses `authRepository.logout()`.
  - Push tap deep-links via `data.url` (`/wallet`, `/circles`, `/circles/{id}`, `/notifications`, `/profile`, `/support`, `/dashboard`).
  - Pull-to-refresh on Home, Wallet, Circles, Notifications, Circle detail; duplicate-submit guard for wallet actions.
- Crashlytics 19.4.4 verified initializing on device in the release build; no fatal exception on launch.
  Firebase Console confirmation (Crashlytics enabled + test event) still needs to be done manually.
- Shareable APK `CashFlowCircle-v1.1-release.apk` replaced with the current signed R8 release (3.6 MB,
  SHA-256 matches `mobile-android/app/build/outputs/apk/release/app-release.apk`).
- Release keystore/backups: repo copy `mobile-android/release-keystore.jks` + `keystore.properties` (git-ignored);
  backup copy outside repo at `C:\Users\HP\Documents\CashFlowCircle-release-keys\`. Also store a copy in a
  password manager / encrypted external drive.
- `.env.example` left as `MAIL_MAILER=smtp` to match production `.env`; `deploy/*` helper scripts and the APK remain untracked.

## Update 2026-12-21 - deployment verified (Step 3/11 complete)
- Production API is live on both hostnames: `https://app.cashflow.oyinoost.com.ng/api/v1/health` and
  `https://cashflow.oyinoost.com.ng/api/v1/health` both return `status: ok`.
- Cron jobs confirmed done on cPanel (direct artisan commands, not `schedule:run`).
- On-device verification on TECNO KI5k (connected via USB):
  - Logged in successfully against the production API (shared DB confirmed).
  - Web test email from Admin → Settings arrives.
  - FCM push verified end-to-end on production: notification appeared on the phone.
- Production FCM setup completed: `storage/firebase-service-account.json` uploaded outside `public/`,
  `FCM_CREDENTIALS_PATH` set in production `.env`, config cache rebuilt.
- Fixed `app/Services/FcmService.php`: FCM HTTP v1 rejects an empty `data` array
  (`Cannot bind a list to map for field 'data'`), so `data` is now omitted when empty. Deployed to production.
- Temporary `public/push-test.php` was deleted after verification.
- Debug APK on phone was rebuilt to point at production API; repo `build.gradle.kts` debug URL restored to local.

## Decisions locked
- Application ID: `com.cashflow.circle`
- App display name: `CashFlow Circle`
- Emulator: installed but kept off; build-only mode chosen to avoid slowing the PC
- Stack: Kotlin, Jetpack Compose, MVVM + Hilt, Retrofit/OkHttp + kotlinx.serialization,
  Room, DataStore, Navigation Compose, Coil, WorkManager, BiometricPrompt, FCM + Crashlytics
- minSdk 26 / targetSdk 36, compileSdk 36
- API base URL (release): `https://app.cashflow.oyinoost.com.ng/api/v1/` (Retrofit requires trailing `/`)
- Debug builds use `http://127.0.0.1:8000/api/v1/` with `adb reverse tcp:8000 tcp:8000`.
- **One install, one database**: `cashflow.oyinoost.com.ng` (web) and `app.cashflow.oyinoost.com.ng` (API) point to the same `public_html/cashflow-app/public` docroot. They share users/wallets/circles.
- App version: `versionCode 2`, `versionName 1.1`
- UI: dark fintech dashboard theme with mint/lime accents, gradient home balance card, dark auth screen

## Already installed / configured
- Android Studio 2026.2.2 at `C:\Program Files\Android\Android Studio` (JBR 25.0.4)
- SDK at `C:\Users\HP\AppData\Local\Android\Sdk`
- cmdline-tools 19.0, platform-tools 37.0.1, platforms;android-36, build-tools;36.1.0, emulator 37.2.13
- System image: `system-images;android-36;google_apis;x86_64` (rev 7) at
  `C:\Users\HP\AppData\Local\Android\Sdk\system-images\android-36\google_apis\x86_64`
  - SHA1 verified: `c6bf44bdcd885bb902b4ba752d111a073ad7a817`
  - First extraction was truncated (missing `vendor.img`); re-extracted fully from the same zip.
- AVD: `cashflow-pixel` (pixel_7) at `C:\Users\HP\.android\avd\cashflow-pixel.avd`
- all SDK licenses accepted
- Separate JDK 21 toolchain (needed because bundled JBR is Java 25):
  `C:\Users\HP\AppData\Local\Android\jdk-21.0.13+9`
  - Set `JAVA_HOME` to this before Gradle/avdmanager commands.
- Gradle 8.14.3 installed at `C:\Users\HP\AppData\Local\Android\gradle-8.14.3`
- `~/.gradle/caches` was deleted to free disk for the emulator; first rebuild will re-download dependencies.

## Completed Android app work
- Project: `C:\Users\HP\Desktop\cashflow\mobile-android`
- Generated Gradle wrapper (8.14.3-bin) and all scaffold sources under
  `app/src/main/java/com/cashflow/circle/`.
- Build tool versions (pinned for AGP 8.13.2 / compileSdk 36):
  - AGP 8.13.2, Kotlin 2.2.21, KSP 2.2.21-2.0.5, Hilt 2.57.2
  - Compose BOM 2025.06.01, activity-compose 1.10.1, lifecycle 2.8.7,
    navigation-compose 2.8.9, hilt-navigation-compose 1.1.0
  - Room 2.7.2, DataStore 1.1.7, WorkManager 2.10.4
- `gradle assembleDebug --no-daemon --console=plain` succeeded (43 tasks).
- APK: `C:\Users\HP\Desktop\cashflow\mobile-android\app\build\outputs\apk\debug\app-debug.apk`
- Emulator booted (`emulator-5554`), APK installed, `com.cashflow.circle/.MainActivity` launched and visible.
- Auth + navigation + API integration implemented (Retrofit/OkHttp, kotlinx.serialization snake_case, Hilt, DataStore token storage, MVVM, Navigation Compose):
  - Login, 2FA/recovery-code screen, dashboard, sign out, saved-session restore.
  - `UserDto.username` is nullable because Laravel returns `null` for seeded members.
  - Verified on device: login → dashboard with token stored; sign out → empty login screen with token cleared; app restart → dashboard restored from saved token.
- Local SQLite DB migration applied: `2019_12_14_000001_create_personal_access_tokens_table`.
- Notifications screen implemented: `/notifications` list cached in Room, unread badge on Home,
  mark-one/read-all actions, offline fallback, and navigation from Home.
- Wallet screen implemented: `/wallet` summary plus `/wallet/transactions` cached offline, balances,
  virtual account, pending withdrawal, savings goals, transaction list, and navigation from Home.
- Circles screens implemented: available/mine list, circle detail, members, rules, payout calendar,
  join contribution slots, pay from wallet, offline Room cache, and navigation from Home.
- Non-blocking build warnings:
  - Unable to strip `libandroidx.graphics.path.so`, `libdatastore_shared_counter.so`

## Stopping point (updated 2026-12-21)
- Steps 1 (Android build), 2 (FCM push), and 3 (deployment) are complete and verified end-to-end.
- Only open item: build a signed release APK/AAB (needs a keystore; none exists in the repo yet).
- Deploy bundle: `C:\Users\HP\Desktop\cashflow\cashflow-app-deploy.zip`.
- The bundle is a full Laravel install with compiled `public/build`, `vendor/`, and a pre-filled
  `.env.production` (new APP_KEY, Brevo + VAPID keys; DB/admin/FCM placeholders).
- Production plan: one install at `public_html/cashflow-app`, both hostnames sharing its `public`
  docroot; old `public_html/cashflow` kept for rollback. See `docs/09-api-subdomain-deployment.md`.
- The old live web site is verified to be an older deployment: `/api/v1/health` there returns 404.
- Debug APK on the phone currently points at the local API. Release points at the production host.

## Earlier stopping point (2026-11-26)
- No download, build, or BITS job is pending; the temporary system-image zip was deleted after verification.
- `gradlew assembleDebug --no-daemon --console=plain` succeeded on 2026-11-26 after the Circles screens were added.
- A physical phone is connected via USB: TECNO KI5k, Android 12, serial `105453737R145229`.
- APK was installed and launched on that phone; `com.cashflow.circle/.MainActivity` is resumed (PID 10842).
- Local Laravel API is running on `127.0.0.1:8000` (PID 18556); `/api/v1/health` returns 200.
- `adb reverse tcp:8000 tcp:8000` is active, so phone `127.0.0.1:8000` reaches the PC API.
- Demo login verified against local API: `admin@cashflow.com` / `password` returns HTTP 200.
- No emulator is running; the AVD, system image, and APK persist.
- Do **not** use `-wipe-data` on next boot (not enough free disk).

## Resume after reboot
1. Open PowerShell in `C:\Users\HP\Desktop\cashflow\mobile-android`.
2. Build without starting the emulator:
   ```powershell
   $env:JAVA_HOME = 'C:\Users\HP\AppData\Local\Android\jdk-21.0.13+9'
   & '.\gradlew.bat' assembleDebug --no-daemon --console=plain
   ```
3. Install/launch on the connected phone (the app uses the production API host):
   ```powershell
   $adb = 'C:\Users\HP\AppData\Local\Android\Sdk\platform-tools\adb.exe'
   & $adb install -r C:\Users\HP\Desktop\cashflow\mobile-android\app\build\outputs\apk\debug\app-debug.apk
   & $adb shell monkey -p com.cashflow.circle -c android.intent.category.LAUNCHER 1
   ```
   For local API testing, temporarily point `API_BASE_URL` in `app/build.gradle.kts` back to
   `http://127.0.0.1:8000/api/v1/` and run `adb reverse tcp:8000 tcp:8000`.
4. Only boot the AVD if explicitly requested:
   ```powershell
   $env:JAVA_HOME = 'C:\Users\HP\AppData\Local\Android\jdk-21.0.13+9'
   $emu = 'C:\Users\HP\AppData\Local\Android\Sdk\emulator\emulator.exe'
   $adb = 'C:\Users\HP\AppData\Local\Android\Sdk\platform-tools\adb.exe'
   Start-Process -FilePath $emu -ArgumentList @('-avd','cashflow-pixel','-no-snapshot-load') -WindowStyle Hidden
   & $adb wait-for-device
   while ((& $adb shell getprop sys.boot_completed 2>$null).Trim() -ne '1') { Start-Sleep -Seconds 10 }
   & $adb shell monkey -p com.cashflow.circle -c android.intent.category.LAUNCHER 1
   ```

## Disk-space notes
- C: free space is ~1.2 GB after emulator boot and app install.
- The emulator requires ~7.4 GB free when creating/wiping the userdata partition;
  avoid `-wipe-data` unless more space is freed.
- Do not rely on editing `disk.dataPartition.size` in AVD `config.ini`; emulator resets it to `6442450944` on launch.

## Release signing (2026-12-21)
- Generated a new self-signed release keystore: `mobile-android/release-keystore.jks` (alias `cashflow-release`,
  RSA 2048, validity 10,000 days) and git-ignored `mobile-android/keystore.properties`.
- **Back up both files securely.** Losing them prevents future signed updates with the same identity.
- Signed builds succeeded:
  - `mobile-android/app/build/outputs/apk/release/app-release.apk` (~15 MB)
  - `mobile-android/app/build/outputs/bundle/release/app-release.aab` (~15 MB)
- Release build points at production API (`https://app.cashflow.oyinoost.com.ng/api/v1/`).
- Not yet uploaded to Play Store; install the APK on-device to smoke-test if desired.

## Still open
- Verify Crashlytics is enabled in Firebase Console and confirm a test event arrives (code + mapping upload done).
- Remove old `public_html/cashflow` + old DB after the new install is fully accepted (rollback kept for now).
- Git remote `origin` (`oost4136/cashflow-overall`) is connected and pushed to `main`; commit/push any new work explicitly.

## FCM verified (2026-12-02)
- Firebase project `cashflow-circle`, package `com.cashflow.circle`.
- `google-services.json` in `mobile-android/app/` (git-ignored).
- Service account in `storage/firebase-service-account.json` (git-ignored).
- Android token registered in `push_subscriptions` (`platform=android`) against the admin user.
- Real push sent via `App\Services\FcmService` with the app backgrounded and observed in
  `dumpsys notification` on the physical phone (channel `cashflow_alerts_v2`).
- Fixed: the notification channel is now created at app startup (`CashFlowApp.kt`) so system-displayed
  background notifications render on the first push.
- Old Downloads installers/ISO and stale partial downloads were deleted with user approval; Gradle cache was also cleared.

## Notification implementation
- Android receives FCM messages in `data.push.CashFlowMessagingService`.
- Notification channel `cashflow_alerts_v2` uses high importance, vibration, and a dedicated small icon.
- Signed-in devices register tokens through `POST /api/v1/push/subscribe`.
- Laravel sends Android pushes via FCM HTTP v1 (`app/Services/FcmService.php`) and prunes invalid tokens.
- Web push was updated for `minishlink/web-push` v11 and only initializes when VAPID keys are configured.

## Backend state (context)
- Laravel API `/api/v1` complete: 49 routes, all controllers/resources done.
- Sanctum bearer tokens (TTL 60 days, ability `member`; 2FA challenge token 5 min).
- Full test suite: 175 passing before the Android/FCM changes; rerun after deployment changes.
