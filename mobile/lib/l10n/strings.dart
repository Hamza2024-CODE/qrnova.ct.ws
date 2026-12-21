class AppStrings {
  final String code;
  const AppStrings(this.code);

  bool get isRtl => code == 'ar';

  String get appTitle => 'QRNova';
  String get navHome => _pick('الرئيسية', 'Accueil', 'Home');
  String get navQr => _pick('QR', 'QR', 'QR');
  String get navScan => _pick('مسح', 'Scanner', 'Scan');
  String get navBarcode => _pick('باركود', 'Codes', 'Barcode');
  String get navBilling => _pick('الاشتراك', 'Plans', 'Plans');
  String get navProfile => _pick('الحساب', 'Profil', 'Profile');

  String get heroTitle => _pick(
        'منصة QRNova لرموز QR والباركود',
        'Plateforme QRNova QR & Codes-barres',
        'QRNova QR & Barcode Platform',
      );
  String get hostingNotice => _pick(
        'ملاحظة InfinityFree: استضافة الملفات معطّلة، واتصال التطبيق المباشر بالخادم يخضع لفحص أمان الاستضافة (aes.js).',
        'Note InfinityFree : l’hébergement de fichiers est désactivé et l’accès API natif peut être bloqué par aes.js.',
        'InfinityFree notice: file hosting is disabled and direct native API access may be blocked by aes.js checks.',
      );
  String get qrInputLabel => _pick('المحتوى أو الرابط', 'Contenu ou URL', 'Payload or URL');
  String get qrTypeLabel => _pick('نوع رمز QR', 'Type de QR Code', 'QR Code Type');
  String get generate => _pick('توليد فوري', 'Générer', 'Generate');
  String get scanHint => _pick(
        'وجّه الكاميرا نحو رمز QR أو باركود لقراءته فوراً.',
        'Pointez la caméra vers un QR Code ou un code-barres.',
        'Point the camera at any QR code or barcode.',
      );
  String get barcodeHint => _pick(
        'أدخل أرقام EAN-13 (12 رقماً) أو UPC-A (11 رقماً) لحساب رقم الفحص تلقائياً.',
        'Saisissez 12 chiffres (EAN-13) ou 11 chiffres (UPC-A) pour calculer la clé.',
        'Enter 12 digits (EAN-13) or 11 digits (UPC-A) to calculate the GS1 check digit.',
      );
  String get baridiTitle => _pick('الدفع اليدوي عبر بريدي موب', 'Paiement manuel BaridiMob', 'Manual BaridiMob Billing');
  String get baridiWarning => _pick(
        'لا تشارك أبداً كلمة المرور أو رقم PIN أو رمز OTP. أرسل مرجع المعاملة الرسمي فقط.',
        'Ne partagez jamais votre mot de passe, PIN ou OTP. Envoyez uniquement la référence officielle.',
        'Never share your password, PIN, or OTP. Submit only the official transaction reference.',
      );
  String get language => _pick('اللغة', 'Langue', 'Language');
  String get darkMode => _pick('الوضع الداكن', 'Mode sombre', 'Dark Mode');
  String get profileSubtitle => _pick('الإعدادات والتفضيلات الشخصية', 'Préférences et paramètres', 'Personal preferences & settings');
  String get privacyTitle => _pick('الخصوصية والأمان', 'Confidentialité et sécurité', 'Privacy & Security');
  String get privacySummary => _pick(
        'لا يطلب QRNova أبداً كلمة مرور بريدي موب أو رمز OTP.',
        'QRNova ne demande jamais votre mot de passe ou OTP BaridiMob.',
        'QRNova never asks for your BaridiMob password or OTP.',
      );
  String get aboutTitle => _pick('حول التطبيق', 'À propos', 'About QRNova');

  String _pick(String ar, String fr, String en) {
    if (code == 'ar') return ar;
    if (code == 'fr') return fr;
    return en;
  }
}
