class AppStrings {
  final String code;
  const AppStrings(this.code);

  bool get isRtl => code == 'ar';
  bool get isAr => code == 'ar';
  bool get isFr => code == 'fr';

  String get appTitle => 'QRNova';
  String get navQr => _pick('QR', 'QR', 'QR');
  String get navPdf => _pick('PDF', 'PDF', 'PDF');
  String get navScan => _pick('مسح', 'Scanner', 'Scan');
  String get navBarcode => _pick('باركود', 'Codes', 'Barcode');
  String get navProfile => _pick('الحساب', 'Profil', 'Profile');

  String get qrInputLabel => _pick('المحتوى أو الرابط', 'Contenu ou URL', 'Payload or URL');
  String get qrTypeLabel => _pick('نوع رمز QR', 'Type de QR Code', 'QR Code Type');
  String get qrTitleLabel => _pick('عنوان الرمز (اختياري)', 'Titre (optionnel)', 'Title (optional)');
  String get qrFrameLabel => _pick('نص الإطار (اختياري)', 'Libellé du cadre', 'Frame CTA label');
  String get generate => _pick('توليد الرمز', 'Générer', 'Generate');
  String get saveHistory => _pick('حفظ في السجل', 'Enregistrer', 'Save to History');
  String get savedToast => _pick('تم الحفظ في السجل المحلي', 'Enregistré dans l’historique', 'Saved to local history');

  String get pdfTitle => _pick('حوّل أي ملف PDF إلى رمز QR Code', 'Convertissez tout PDF en QR Code', 'Convert Any PDF Into a QR Code');
  String get pdfSubtitle => _pick(
        'ارفع كتالوجاتك، قوائم الطعام، الكتب، أو الفواتير، واحصل فوراً على رمز QR جاهز للطباعة والمشاركة مع عملائك عبر الهواتف الذكية.',
        'Partagez vos catalogues, menus, livres ou factures avec un QR Code prêt à imprimer.',
        'Turn catalogs, menus, books, or invoices into an instant print-ready QR code.',
      );
  String get pdfDropTitle => _pick('اسحب وأفلت ملف الـ PDF هنا', 'Glissez-déposez votre PDF ici', 'Drop your PDF link here');
  String get pdfDropSub => _pick('أو الصق رابط Google Drive / Dropbox / HTTPS (الحد الأقصى: 50 ميجابايت)', 'Ou collez un lien Drive / Dropbox / HTTPS (max 50 Mo)', 'Paste a Google Drive / Dropbox / HTTPS PDF link (max 50 MB)');
  String get pdfUrlLabel => _pick('رابط ملف PDF', 'Lien du fichier PDF', 'PDF URL');
  String get pdfBtn => _pick('توليد رمز QR للـ PDF', 'Générer le QR PDF', 'Generate PDF QR');

  String get scanHint => _pick(
        'وجّه الكاميرا نحو رمز QR أو باركود لقراءته وحفظه تلقائياً.',
        'Pointez la caméra vers un QR Code ou code-barres.',
        'Point your camera at any QR code or barcode.',
      );
  String get barcodeHint => _pick(
        'يدعم 10 معايير عالمية مع رسم باركود حقيقي وحساب تلقائي لرقم الفحص GS1.',
        '10 formats standards avec rendu réel et clé de contrôle GS1 automatique.',
        '10 global standards with real rendered bars and automatic GS1 check digits.',
      );

  String get baridiTitle => _pick('خطط الاشتراك والدفع عبر بريدي موب', 'Plans & paiement BaridiMob', 'Plans & BaridiMob Billing');
  String get baridiWarning => _pick(
        'لا تشارك أبداً كلمة المرور أو رقم PIN أو رمز OTP. أرسل مرجع المعاملة الرسمي فقط.',
        'Ne partagez jamais votre mot de passe, PIN ou OTP. Envoyez uniquement la référence officielle.',
        'Never share your password, PIN, or OTP. Submit only the official transaction reference.',
      );

  String get historyTitle => _pick('السجل والمفضلة', 'Historique & Favoris', 'History & Favorites');
  String get developerTitle => _pick('مطور المنصة', 'Développeur de la plateforme', 'Platform Developer');
  String get language => _pick('اللغة', 'Langue', 'Language');
  String get darkMode => _pick('الوضع الداكن', 'Mode sombre', 'Dark Mode');
  String get profileSubtitle => _pick('الإعدادات والأدوات الشخصية', 'Préférences et outils', 'Preferences & tools');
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
