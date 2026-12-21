import 'package:flutter/material.dart';
import '../l10n/strings.dart';
import '../widgets/glass_ui.dart';

class DeveloperScreen extends StatelessWidget {
  const DeveloperScreen({super.key, required this.strings});
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final s = strings;
    final projects = const [
      ('WSAP — WorldSkills Algeria', 'PHP, Laravel, MySQL', 'National vocational competitions & digital certificates.'),
      ('Tassyir ERP', 'C#, .NET, SQL Server', 'Unified ERP for vocational training centers across Algeria.'),
      ('SGFEP Platform', 'Java, Microservices, Redis', 'National analytics platform for MFEP decision-makers.'),
      ('Tawjih AI Engine', 'Python, TensorFlow, PWA', 'AI-powered vocational guidance & career recommendations.'),
    ];

    final tech = const [
      'PHP 8.x', 'Native MVC', 'Laravel', 'C# / ASP.NET', 'Java EE',
      'JavaScript', 'Dart / Flutter', 'MySQL / MariaDB', 'Redis',
      'Tailwind / Glass UI', 'PWA', 'Linux / Nginx', 'Google Cloud', 'Huawei Cloud',
    ];

    return GlassBackdrop(
      child: Scaffold(
        backgroundColor: Colors.transparent,
        appBar: AppBar(title: Text(s.developerTitle, style: const TextStyle(fontWeight: FontWeight.w800))),
        body: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(26),
                gradient: const LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [Color(0xFF0D1527), Color(0xFF009688)],
                ),
              ),
              child: Column(
                children: [
                  Container(
                    width: 80,
                    height: 80,
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(24),
                      gradient: const LinearGradient(colors: [Color(0xFF009688), Color(0xFF3B82F6)]),
                      border: Border.all(color: Colors.white54, width: 2),
                    ),
                    child: const Center(
                      child: Text('HB', style: TextStyle(color: Colors.white, fontSize: 28, fontWeight: FontWeight.w900)),
                    ),
                  ),
                  const SizedBox(height: 12),
                  Text(
                    s.isAr ? 'حمزة بوبكر الصديق' : 'Hamza Boubakar Seddik',
                    style: const TextStyle(color: Colors.white, fontSize: 22, fontWeight: FontWeight.w900),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    s.isAr
                        ? 'مهندس برمجيات ومطور متعدد المنصات · MFEP الجزائر'
                        : 'Software Engineer · Enterprise Systems Architect · MFEP Algeria',
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: Colors.white70, fontSize: 13),
                  ),
                  const SizedBox(height: 12),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    alignment: WrapAlignment.center,
                    children: [
                      _heroChip(Icons.emoji_events_outlined, s.isAr ? 'المركز الأول 2026' : '1st Place Hackathon 2026'),
                      _heroChip(Icons.location_on_outlined, s.isAr ? 'الجزائر العاصمة' : 'Algiers, Algeria'),
                      _heroChip(Icons.workspace_premium_outlined, s.isAr ? '+7 سنوات خبرة' : '7+ Years Exp'),
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
            GlassSurface(
              padding: const EdgeInsets.all(16),
              child: Text(
                s.isAr
                    ? 'مهندس برمجيات ومطور متعدد المنصات بوزارة التكوين والتعليم المهنيين (MFEP). متخصص في بناء الأنظمة المؤسسية، تطبيقات ERP، الميكروسيرفيس، REST APIs وتطبيقات الويب والموبايل التقدمية PWA.'
                    : 'Software Engineer and Multi-Platform Developer at the Ministry of Vocational Training and Education (MFEP) in Algiers. Specializing in ERP systems, microservices, REST APIs, and cross-platform PWAs.',
              ),
            ),
            const SizedBox(height: 14),
            GlassSurface(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Tech Stack', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                  const SizedBox(height: 10),
                  Wrap(
                    spacing: 6,
                    runSpacing: 6,
                    children: [for (final t in tech) Chip(label: Text(t, style: const TextStyle(fontSize: 12)))],
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
            for (final p in projects)
              GlassSurface(
                margin: const EdgeInsets.only(bottom: 10),
                padding: const EdgeInsets.all(14),
                child: ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: const Icon(Icons.layers_rounded, color: Color(0xFF009688)),
                  title: Text(p.$1, style: const TextStyle(fontWeight: FontWeight.w800)),
                  subtitle: Text('${p.$3}\n${p.$2}'),
                ),
              ),
            GlassSurface(
              padding: const EdgeInsets.all(14),
              child: const Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  ListTile(contentPadding: EdgeInsets.zero, leading: Icon(Icons.email_outlined), title: SelectableText('boubakarseddikh@gmail.com')),
                  ListTile(contentPadding: EdgeInsets.zero, leading: Icon(Icons.link_rounded), title: SelectableText('linkedin.com/in/hamza-boubakare-seddike')),
                  ListTile(contentPadding: EdgeInsets.zero, leading: Icon(Icons.code_rounded), title: SelectableText('github.com/Hamza2024-CODE/hamza-Portfolio')),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  static Widget _heroChip(IconData icon, String label) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.14),
          borderRadius: BorderRadius.circular(999),
          border: Border.all(color: Colors.white24),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, color: Colors.white, size: 14),
            const SizedBox(width: 5),
            Text(label, style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w600)),
          ],
        ),
      );
}
