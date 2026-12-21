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
  String get sharePng => _pick('مشاركة PNG', 'Partager PNG', 'Share PNG');
  String get savePng => _pick('حفظ PNG', 'Sauver PNG', 'Save PNG');
  String get pngSavedToast => _pick('تم حفظ صورة PNG بنجاح', 'Image PNG enregistrée', 'PNG image saved successfully');
  String get pngFailedToast => _pick('تعذّر تصدير الصورة حالياً', 'Échec de l’export PNG', 'Could not export PNG image');
  String get savedToast => _pick('تم الحفظ في السجل المحلي', 'Enregistré dans l’historique', 'Saved to local history');

  // Account & Cloud Portal
  String get accountTitle => _pick('الحساب الشخصي', 'Compte personnel', 'Personal Account');
  String get signInPromptTitle => _pick('افتح حسابك الشخصي', 'Ouvrir mon compte', 'Sign in to Your Account');
  String get signInPromptSub => _pick('اضغط لتسجيل الدخول أو إنشاء ملفك', 'Appuyez pour vous connecter ou créer votre profil', 'Tap to sign in or set up your profile');
  String get webAccountTitle => _pick('حسابك على منصة QRNova', 'Compte Web QRNova', 'QRNova Web Account');
  String get webAccountSub => _pick('إدارة رموزك الديناميكية والاشتراكات والفواتير السحابية', 'Gérez vos QR dynamiques, plans et factures en ligne', 'Manage dynamic QR codes, plans, and cloud invoices');
  String get openLoginWeb => _pick('تسجيل الدخول إلى المنصة', 'Se connecter sur le web', 'Sign In on Web');
  String get openRegisterWeb => _pick('إنشاء حساب', 'Créer un compte', 'Register');
  String get openDashboardWeb => _pick('لوحة التحكم', 'Tableau de bord', 'Dashboard');
  String get adminConsoleTitle => _pick('لوحة تحكم المطور (Super Admin)', 'Console Super Admin', 'Super Admin Console');
  String get openAdminWeb => _pick('فتح لوحة الإدارة', 'Ouvrir Admin', 'Open Admin');
  String get openAdminPaymentsWeb => _pick('مراجعة المدفوعات', 'Paiements', 'Payments Queue');
  String get localProfileTitle => _pick('بيانات ملفك داخل التطبيق', 'Profil local dans l’app', 'In-App Personal Profile');
  String get localProfileSub => _pick('تُحفظ على هذا الجهاز فقط لعرض اسمك وبريدك بسهولة', 'Enregistré localement sur cet appareil uniquement', 'Saved locally on this device only');
  String get fullNameLabel => _pick('الاسم الكامل', 'Nom complet', 'Full Name');
  String get emailLabel => _pick('البريد الإلكتروني', 'E-mail', 'Email Address');
  String get phoneLabel => _pick('رقم الهاتف (اختياري)', 'Téléphone (optionnel)', 'Phone (optional)');
  String get companyLabel => _pick('المتجر / المؤسسة (اختياري)', 'Entreprise (optionnel)', 'Company / Store (optional)');
  String get saveProfile => _pick('حفظ بيانات الحساب', 'Enregistrer le profil', 'Save Profile');
  String get clearProfile => _pick('تسجيل الخروج من التطبيق', 'Se déconnecter', 'Sign Out');
  String get accountSavedToast => _pick('تم حفظ بيانات حسابك الشخصي', 'Profil enregistré', 'Account profile saved');
  String get signedOutToast => _pick('تم تسجيل الخروج من الملف المحلي', 'Déconnecté du profil local', 'Signed out of local profile');

  // PDF & Phone File Picker
  String get pdfTitle => _pick('حوّل أي ملف PDF إلى رمز QR Code', 'Convertissez tout PDF en QR Code', 'Convert Any PDF Into a QR Code');
  String get pdfSubtitle => _pick(
        'اختر ملف PDF من هاتفك أو الصق رابطاً جاهزاً للحصول على رمز QR قابل للطباعة والمشاركة.',
        'Sélectionnez un PDF depuis votre téléphone ou collez un lien prêt à imprimer.',
        'Pick a PDF from your phone or paste a link to generate a print-ready QR code.',
      );
  String get pdfDropTitle => _pick('اضغط لاختيار ملف PDF من هاتفك', 'Touchez pour choisir un PDF', 'Tap to Pick a PDF From Phone');
  String get pdfDropSub => _pick('يدعم ملفات PDF حتى 50 ميجابايت مع التحقق من سلامة الملف', 'Fichiers PDF jusqu’à 50 Mo avec vérification', 'Supports PDF files up to 50 MB with header verification');
  String get pickAnyFileBtn => _pick('اختيار ملف آخر من الهاتف', 'Choisir un autre fichier', 'Pick Another File');
  String get removeFileBtn => _pick('إزالة الملف', 'Retirer', 'Remove');
  String get validPdfBadge => _pick('PDF صالح ✓', 'PDF valide ✓', 'Valid PDF ✓');
  String get fileSelectedBadge => _pick('تم اختيار الملف ✓', 'Fichier sélectionné ✓', 'File Selected ✓');
  String get fileTooLargeError => _pick('حجم الملف يتجاوز الحد الأقصى المسموح به (50 ميجابايت).', 'Fichier trop volumineux (max 50 Mo).', 'File exceeds the 50 MB maximum limit.');
  String get invalidPdfHeaderError => _pick('هذا الملف لا يحتوي على ترويسة PDF صالحة (%PDF-).', 'En-tête PDF invalide (%PDF-).', 'Selected file does not have a valid %PDF- header.');
  String get pickedFileHint => _pick(
        'تم التحقق من الملف على هاتفك! لمشاركته عبر QR يعمل عند الجميع، ارفعه على Google Drive / Dropbox أو حسابك السحابي ثم الصق الرابط أدناه.',
        'Fichier vérifié ! Pour créer un QR accessible par tous, hébergez-le sur Drive / Dropbox ou votre compte web puis collez son lien ci-dessous.',
        'File verified on device! To create a scannable QR for anyone, upload it to Drive / Dropbox or your cloud dashboard and paste its link below.',
      );
  String get saveFileRecordBtn => _pick('حفظ في السجل', 'Sauver', 'Save to History');
  String get openWebUploadBtn => _pick('فتح استوديو الويب', 'Ouvrir sur le web', 'Open Web Studio');
  String get pdfUrlLabel => _pick('رابط ملف PDF أو الملف', 'Lien du fichier PDF', 'PDF / File URL');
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
