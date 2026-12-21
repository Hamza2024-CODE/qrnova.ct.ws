# QRNova Mobile App (Flutter — Phase 15 Scaffold)

## Targets
- Android APK / AAB (requires local Flutter SDK + Android SDK)
- iOS IPA (requires macOS + Xcode + Apple Developer signing)

## Important Hosting Compatibility Notice (InfinityFree)
**InfinityFree is NOT a guaranteed native mobile API hosting platform** due to its browser-based JavaScript challenge (`aes.js`). Direct `Dio` HTTP calls from native Android/iOS apps to an InfinityFree-hosted backend are commonly blocked.
- Do **NOT** bypass hosting security checks.
- Do **NOT** embed database credentials or secrets inside the Flutter binary.
- Test connectivity explicitly on your target host before claiming production mobile sync.

## Local Build Commands (when Flutter SDK is installed)
```bash
cd mobile
flutter pub get
flutter build apk --debug
flutter build apk --release
flutter build appbundle --release
```
For iOS (on macOS only):
```bash
flutter build ipa
```

## Status
Scaffold created only. **Not compiled or tested on Android/iOS devices** in this Windows environment (no Flutter SDK / Xcode available here).
