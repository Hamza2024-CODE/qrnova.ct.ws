import 'dart:ui';
import 'package:flutter/material.dart';

/// Reusable Liquid-Glass / Glassmorphism surface matching QRNova's blue & white identity.
class GlassSurface extends StatelessWidget {
  const GlassSurface({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(16),
    this.borderRadius = 22,
    this.blur = 20,
    this.opacity,
    this.margin,
    this.boxShadow,
  });

  final Widget child;
  final EdgeInsetsGeometry padding;
  final double borderRadius;
  final double blur;
  final double? opacity;
  final EdgeInsetsGeometry? margin;
  final List<BoxShadow>? boxShadow;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final fillOpacity = opacity ?? (isDark ? 0.12 : 0.72);
    final fillColor = isDark
        ? const Color(0xFF1E293B).withValues(alpha: fillOpacity + 0.42)
        : Colors.white.withValues(alpha: fillOpacity);
    final borderColor = isDark
        ? Colors.white.withValues(alpha: 0.14)
        : Colors.white.withValues(alpha: 0.85);

    return Container(
      margin: margin,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(borderRadius),
        boxShadow: boxShadow ??
            [
              BoxShadow(
                color: isDark
                    ? Colors.black.withValues(alpha: 0.35)
                    : const Color(0xFF1455A0).withValues(alpha: 0.08),
                blurRadius: 24,
                offset: const Offset(0, 10),
              ),
            ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(borderRadius),
        child: BackdropFilter(
          filter: ImageFilter.blur(sigmaX: blur, sigmaY: blur),
          child: Container(
            padding: padding,
            decoration: BoxDecoration(
              color: fillColor,
              borderRadius: BorderRadius.circular(borderRadius),
              border: Border.all(color: borderColor, width: 1.15),
            ),
            child: child,
          ),
        ),
      ),
    );
  }
}

/// Ambient soft gradient backdrop so frosted glass surfaces catch depth and color.
class GlassBackdrop extends StatelessWidget {
  const GlassBackdrop({super.key, required this.child});
  final Widget child;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return DecoratedBox(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: isDark
              ? const [Color(0xFF071021), Color(0xFF0D1B36), Color(0xFF0B162C)]
              : const [Color(0xFFEAF2FF), Color(0xFFF4F8FF), Color(0xFFDCEBFF)],
        ),
      ),
      child: Stack(
        children: [
          Positioned(
            top: -80,
            right: -60,
            child: _GlowOrb(
              size: 240,
              color: (isDark ? const Color(0xFF2563EB) : const Color(0xFF3B82F6))
                  .withValues(alpha: isDark ? 0.28 : 0.22),
            ),
          ),
          Positioned(
            bottom: 40,
            left: -70,
            child: _GlowOrb(
              size: 260,
              color: (isDark ? const Color(0xFF1D4ED8) : const Color(0xFF1455A0))
                  .withValues(alpha: isDark ? 0.24 : 0.14),
            ),
          ),
          child,
        ],
      ),
    );
  }
}

class _GlowOrb extends StatelessWidget {
  const _GlowOrb({required this.size, required this.color});
  final double size;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return IgnorePointer(
      child: Container(
        width: size,
        height: size,
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          gradient: RadialGradient(
            colors: [color, color.withValues(alpha: 0)],
          ),
        ),
      ),
    );
  }
}

/// Floating pill-shaped Liquid-Glass navigation bar inspired by the reference screenshot.
class FloatingPillNavBar extends StatelessWidget {
  const FloatingPillNavBar({
    super.key,
    required this.selectedIndex,
    required this.onSelect,
  });

  final int selectedIndex;
  final ValueChanged<int> onSelect;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final activePillColor = isDark
        ? Colors.white.withValues(alpha: 0.16)
        : const Color(0xFF0F172A).withValues(alpha: 0.07);
    final activeIconColor = isDark ? Colors.white : const Color(0xFF0F172A);
    final inactiveIconColor = isDark
        ? Colors.white.withValues(alpha: 0.68)
        : const Color(0xFF0F172A).withValues(alpha: 0.72);

    final items = const [
      (Icons.qr_code_2_outlined, Icons.qr_code_2_rounded, 'QR'),
      (Icons.picture_as_pdf_outlined, Icons.picture_as_pdf_rounded, 'PDF'),
      (Icons.qr_code_scanner_outlined, Icons.qr_code_scanner_rounded, 'Scan'),
      (Icons.view_week_outlined, Icons.view_week_rounded, 'Barcode'),
    ];

    return SafeArea(
      top: false,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 14),
        child: GlassSurface(
          borderRadius: 999,
          blur: 24,
          opacity: isDark ? 0.22 : 0.82,
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
          boxShadow: [
            BoxShadow(
              color: isDark
                  ? Colors.black.withValues(alpha: 0.45)
                  : const Color(0xFF0F172A).withValues(alpha: 0.12),
              blurRadius: 28,
              offset: const Offset(0, 12),
            ),
          ],
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              for (int i = 0; i < items.length; i++)
                _NavIconItem(
                  icon: selectedIndex == i ? items[i].$2 : items[i].$1,
                  semanticLabel: items[i].$3,
                  isActive: selectedIndex == i,
                  pillColor: activePillColor,
                  iconColor: selectedIndex == i ? activeIconColor : inactiveIconColor,
                  onTap: () => onSelect(i),
                ),
              _ProfileAvatarNavItem(
                isActive: selectedIndex == 4,
                pillColor: activePillColor,
                isDark: isDark,
                onTap: () => onSelect(4),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _NavIconItem extends StatelessWidget {
  const _NavIconItem({
    required this.icon,
    required this.semanticLabel,
    required this.isActive,
    required this.pillColor,
    required this.iconColor,
    required this.onTap,
  });

  final IconData icon;
  final String semanticLabel;
  final bool isActive;
  final Color pillColor;
  final Color iconColor;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      selected: isActive,
      label: semanticLabel,
      child: GestureDetector(
        onTap: onTap,
        behavior: HitTestBehavior.opaque,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 220),
          curve: Curves.easeOutCubic,
          width: 62,
          height: 46,
          decoration: BoxDecoration(
            color: isActive ? pillColor : Colors.transparent,
            borderRadius: BorderRadius.circular(999),
          ),
          child: Icon(icon, size: 26, color: iconColor),
        ),
      ),
    );
  }
}

class _ProfileAvatarNavItem extends StatelessWidget {
  const _ProfileAvatarNavItem({
    required this.isActive,
    required this.pillColor,
    required this.isDark,
    required this.onTap,
  });

  final bool isActive;
  final Color pillColor;
  final bool isDark;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      selected: isActive,
      label: 'Profile',
      child: GestureDetector(
        onTap: onTap,
        behavior: HitTestBehavior.opaque,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 220),
          curve: Curves.easeOutCubic,
          width: 62,
          height: 46,
          decoration: BoxDecoration(
            color: isActive ? pillColor : Colors.transparent,
            borderRadius: BorderRadius.circular(999),
          ),
          child: Center(
            child: Stack(
              clipBehavior: Clip.none,
              children: [
                Container(
                  width: 32,
                  height: 32,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    gradient: const LinearGradient(
                      colors: [Color(0xFF1455A0), Color(0xFF3B82F6)],
                    ),
                    border: Border.all(
                      color: isActive
                          ? (isDark ? Colors.white : const Color(0xFF0F172A))
                          : Colors.transparent,
                      width: 1.8,
                    ),
                  ),
                  child: const Icon(Icons.person_rounded, color: Colors.white, size: 19),
                ),
                Positioned(
                  right: -1,
                  bottom: -1,
                  child: Container(
                    width: 10,
                    height: 10,
                    decoration: BoxDecoration(
                      color: const Color(0xFF10B981),
                      shape: BoxShape.circle,
                      border: Border.all(
                        color: isDark ? const Color(0xFF1E293B) : Colors.white,
                        width: 1.8,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
