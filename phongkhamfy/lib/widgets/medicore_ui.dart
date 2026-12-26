import 'package:flutter/material.dart';
import '../theme/app_theme.dart';
import 'actor_avatar_button.dart';
import 'notification_bell_button.dart';

class MediCoreNavItem {
  final IconData icon;
  final String label;
  const MediCoreNavItem({required this.icon, required this.label});
}

/// Responsive flagship medical shell adapting across Mobile (<640), Tablet (640-1023), and Desktop (>=1024).
class MediCoreShell extends StatefulWidget {
  final String title;
  final String roleLabel;
  final Color accentColor;
  final List<MediCoreNavItem> navItems;
  final List<Widget> pages;
  final VoidCallback? onRefresh;
  final VoidCallback? onLogout;
  final List<Widget>? extraActions;

  const MediCoreShell({
    super.key,
    required this.title,
    required this.roleLabel,
    required this.navItems,
    required this.pages,
    this.accentColor = AppColors.primary,
    this.onRefresh,
    this.onLogout,
    this.extraActions,
  });

  @override
  State<MediCoreShell> createState() => _MediCoreShellState();
}

class _MediCoreShellState extends State<MediCoreShell> {
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandTeal = Color(0xFF0E7C94);

  int _index = 0;

  List<Color> get _gradientColors => [
        _brandDark,
        widget.accentColor,
        _brandTeal,
      ];

  String get _roleInitials {
    final parts = widget.roleLabel.trim().split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    if (parts.isEmpty) return 'NV';
    if (parts.length == 1) return parts.first.substring(0, 1).toUpperCase();
    return '${parts.first[0]}${parts.last[0]}'.toUpperCase();
  }

  @override
  Widget build(BuildContext context) {
    final width = MediaQuery.of(context).size.width;
    final isDesktop = width >= 1024;
    final isTablet = width >= 640 && width < 1024;
    final safeIndex = widget.pages.isEmpty ? 0 : _index.clamp(0, widget.pages.length - 1);

    final bodyContent = AnimatedSwitcher(
      duration: const Duration(milliseconds: 220),
      switchInCurve: Curves.easeOutCubic,
      switchOutCurve: Curves.easeInCubic,
      child: KeyedSubtree(
        key: ValueKey<int>(safeIndex),
        child: widget.pages[safeIndex],
      ),
    );

    if (isDesktop || isTablet) {
      return Scaffold(
        backgroundColor: AppColors.bg,
        body: Row(
          children: [
            if (isDesktop)
              Container(
                width: 264,
                decoration: BoxDecoration(
                  color: AppColors.surface,
                  border: const Border(right: BorderSide(color: Color(0xFFE6ECF4))),
                  boxShadow: [
                    BoxShadow(
                      color: _brandDark.withValues(alpha: 0.04),
                      blurRadius: 18,
                      offset: const Offset(4, 0),
                    ),
                  ],
                ),
                child: Column(
                  children: [
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.fromLTRB(20, 24, 20, 20),
                      decoration: BoxDecoration(
                        gradient: LinearGradient(
                          colors: _gradientColors,
                          begin: Alignment.topLeft,
                          end: Alignment.bottomRight,
                        ),
                      ),
                      child: Stack(
                        children: [
                          Positioned(
                            top: -28,
                            right: -24,
                            child: Container(
                              width: 100,
                              height: 100,
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                color: Colors.white.withValues(alpha: 0.08),
                              ),
                            ),
                          ),
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Container(
                                    width: 40,
                                    height: 40,
                                    padding: const EdgeInsets.all(2),
                                    decoration: BoxDecoration(
                                      color: Colors.white.withValues(alpha: 0.22),
                                      borderRadius: BorderRadius.circular(12),
                                    ),
                                    child: ClipRRect(
                                      borderRadius: BorderRadius.circular(10),
                                      child: Image.asset('assets/icon/app_icon.png', fit: BoxFit.cover),
                                    ),
                                  ),
                                  const SizedBox(width: 11),
                                  const Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          'MediCore',
                                          style: TextStyle(
                                            color: Colors.white,
                                            fontSize: 18,
                                            fontWeight: FontWeight.w800,
                                            letterSpacing: 0.4,
                                          ),
                                        ),
                                        Text(
                                          'Hệ thống Y khoa Số',
                                          style: TextStyle(
                                            color: Colors.white70,
                                            fontSize: 11,
                                            fontWeight: FontWeight.w500,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 14),
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 5),
                                decoration: BoxDecoration(
                                  color: Colors.white.withValues(alpha: 0.18),
                                  borderRadius: BorderRadius.circular(20),
                                  border: Border.all(color: Colors.white.withValues(alpha: 0.24)),
                                ),
                                child: Text(
                                  widget.roleLabel,
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 14),
                    Expanded(
                      child: ListView.builder(
                        padding: const EdgeInsets.symmetric(horizontal: 12),
                        itemCount: widget.navItems.length,
                        itemBuilder: (_, i) {
                          final item = widget.navItems[i];
                          final selected = i == _index;
                          return AnimatedContainer(
                            duration: const Duration(milliseconds: 180),
                            margin: const EdgeInsets.only(bottom: 5),
                            decoration: BoxDecoration(
                              gradient: selected
                                  ? LinearGradient(
                                      colors: [
                                        widget.accentColor.withValues(alpha: 0.14),
                                        widget.accentColor.withValues(alpha: 0.05),
                                      ],
                                    )
                                  : null,
                              borderRadius: BorderRadius.circular(14),
                              border: selected
                                  ? Border.all(color: widget.accentColor.withValues(alpha: 0.22))
                                  : null,
                            ),
                            child: Material(
                              color: Colors.transparent,
                              child: ListTile(
                                dense: true,
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              leading: Container(
                                width: 32,
                                height: 32,
                                decoration: BoxDecoration(
                                  color: selected
                                      ? widget.accentColor
                                      : const Color(0xFFF3F6FA),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Icon(
                                  item.icon,
                                  size: 17,
                                  color: selected ? Colors.white : const Color(0xFF627D98),
                                ),
                              ),
                              title: Text(
                                item.label,
                                style: TextStyle(
                                  fontSize: 13.5,
                                  fontWeight: selected ? FontWeight.w700 : FontWeight.w600,
                                  color: selected ? widget.accentColor : const Color(0xFF334E68),
                                ),
                              ),
                                onTap: () => setState(() => _index = i),
                              ),
                            ),
                          );
                        },
                      ),
                    ),
                    if (widget.onLogout != null)
                      Container(
                        padding: const EdgeInsets.all(14),
                        decoration: const BoxDecoration(
                          border: Border(top: BorderSide(color: Color(0xFFE6ECF4))),
                        ),
                        child: SizedBox(
                          width: double.infinity,
                          height: 42,
                          child: OutlinedButton.icon(
                            onPressed: widget.onLogout,
                            icon: const Icon(Icons.logout_rounded, size: 17, color: AppColors.danger),
                            label: const Text(
                              'Đăng xuất',
                              style: TextStyle(color: AppColors.danger, fontWeight: FontWeight.w700),
                            ),
                            style: OutlinedButton.styleFrom(
                              backgroundColor: AppColors.danger.withValues(alpha: 0.05),
                              side: BorderSide(color: AppColors.danger.withValues(alpha: 0.25)),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                          ),
                        ),
                      ),
                  ],
                ),
              )
            else
              NavigationRail(
                selectedIndex: _index,
                onDestinationSelected: (i) => setState(() => _index = i),
                backgroundColor: AppColors.surface,
                indicatorColor: widget.accentColor.withValues(alpha: 0.14),
                selectedIconTheme: IconThemeData(color: widget.accentColor),
                labelType: NavigationRailLabelType.all,
                leading: Padding(
                  padding: const EdgeInsets.symmetric(vertical: 12),
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(12),
                    child: Image.asset('assets/icon/app_icon.png', width: 38, height: 38, fit: BoxFit.cover),
                  ),
                ),
                trailing: widget.onLogout != null
                    ? Padding(
                        padding: const EdgeInsets.only(bottom: 12),
                        child: IconButton(
                          onPressed: widget.onLogout,
                          icon: const Icon(Icons.logout_rounded, color: AppColors.danger),
                          tooltip: 'Đăng xuất',
                        ),
                      )
                    : null,
                destinations: widget.navItems
                    .map((e) => NavigationRailDestination(
                          icon: Icon(e.icon),
                          label: Text(e.label, style: const TextStyle(fontSize: 11)),
                        ))
                    .toList(),
              ),
            Expanded(
              child: Column(
                children: [
                  Container(
                    height: 68,
                    padding: const EdgeInsets.symmetric(horizontal: 24),
                    decoration: BoxDecoration(
                      color: AppColors.surface,
                      border: const Border(bottom: BorderSide(color: Color(0xFFE6ECF4))),
                      boxShadow: [
                        BoxShadow(
                          color: _brandDark.withValues(alpha: 0.03),
                          blurRadius: 10,
                          offset: const Offset(0, 2),
                        ),
                      ],
                    ),
                    child: Row(
                      children: [
                        Flexible(
                          child: Text(
                            widget.title,
                            style: const TextStyle(
                              fontSize: 18,
                              fontWeight: FontWeight.w800,
                              color: Color(0xFF102A43),
                              letterSpacing: -0.2,
                            ),
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        const SizedBox(width: 10),
                        MediCoreBadge(text: widget.navItems[safeIndex].label, color: widget.accentColor),
                        const Spacer(),
                        if (widget.extraActions != null)
                          IconTheme(
                            data: IconThemeData(color: widget.accentColor),
                            child: Row(mainAxisSize: MainAxisSize.min, children: widget.extraActions!),
                          ),
                        NotificationBellButton(iconColor: widget.accentColor),
                        if (widget.onRefresh != null)
                          IconButton(
                            onPressed: widget.onRefresh,
                            icon: Icon(Icons.refresh_rounded, color: widget.accentColor),
                            tooltip: 'Làm mới dữ liệu',
                          ),
                        const SizedBox(width: 8),
                        ActorAvatarButton(
                          size: 38,
                          fallbackInitials: _roleInitials,
                          accentColor: widget.accentColor,
                          borderColor: widget.accentColor.withValues(alpha: 0.45),
                        ),
                      ],
                    ),
                  ),
                  Expanded(
                    child: Center(
                      child: ConstrainedBox(
                        constraints: const BoxConstraints(maxWidth: 1280),
                        child: bodyContent,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      );
    }

    // Mobile (< 640px): Curved 3-stop gradient header + floating bottom navigation
    return Scaffold(
      backgroundColor: AppColors.bg,
      body: Column(
        children: [
          Container(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: _gradientColors,
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: const BorderRadius.vertical(bottom: Radius.circular(26)),
              boxShadow: [
                BoxShadow(
                  color: _brandDark.withValues(alpha: 0.16),
                  blurRadius: 18,
                  offset: const Offset(0, 6),
                ),
              ],
            ),
            clipBehavior: Clip.antiAlias,
            child: Stack(
              children: [
                Positioned(
                  top: -32,
                  right: -20,
                  child: Container(
                    width: 120,
                    height: 120,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      color: Colors.white.withValues(alpha: 0.08),
                    ),
                  ),
                ),
                SafeArea(
                  bottom: false,
                  child: Padding(
                    padding: const EdgeInsets.fromLTRB(16, 12, 12, 16),
                    child: Row(
                      children: [
                        ActorAvatarButton(
                          size: 44,
                          fallbackInitials: _roleInitials,
                          accentColor: widget.accentColor,
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                widget.title,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 16.5,
                                  fontWeight: FontWeight.w800,
                                  letterSpacing: -0.2,
                                ),
                              ),
                              const SizedBox(height: 3),
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                decoration: BoxDecoration(
                                  color: Colors.white.withValues(alpha: 0.18),
                                  borderRadius: BorderRadius.circular(20),
                                ),
                                child: Text(
                                  '${widget.roleLabel} • ${widget.navItems[safeIndex].label}',
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 11,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                        if (widget.extraActions != null) ...[
                          IconTheme(
                            data: const IconThemeData(color: Colors.white, size: 20),
                            child: Row(mainAxisSize: MainAxisSize.min, children: widget.extraActions!),
                          ),
                        ],
                        const NotificationBellButton(iconColor: Colors.white),
                        if (widget.onRefresh != null)
                          _headerActionPill(
                            icon: Icons.refresh_rounded,
                            tooltip: 'Làm mới',
                            onTap: widget.onRefresh!,
                          ),
                        if (widget.onLogout != null) ...[
                          const SizedBox(width: 6),
                          _headerActionPill(
                            icon: Icons.logout_rounded,
                            tooltip: 'Đăng xuất',
                            onTap: widget.onLogout!,
                          ),
                        ],
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
          Expanded(child: bodyContent),
        ],
      ),
      bottomNavigationBar: widget.navItems.length < 2
          ? null
          : Container(
        decoration: BoxDecoration(
          color: AppColors.surface,
          boxShadow: [
            BoxShadow(
              color: _brandDark.withValues(alpha: 0.08),
              blurRadius: 16,
              offset: const Offset(0, -4),
            ),
          ],
        ),
        child: NavigationBar(
          selectedIndex: safeIndex,
          onDestinationSelected: (i) => setState(() => _index = i),
          backgroundColor: AppColors.surface,
          elevation: 0,
          indicatorColor: widget.accentColor.withValues(alpha: 0.14),
          destinations: widget.navItems
              .map(
                (e) => NavigationDestination(
                  icon: Icon(e.icon, color: const Color(0xFF627D98)),
                  selectedIcon: Icon(e.icon, color: widget.accentColor),
                  label: e.label,
                ),
              )
              .toList(),
        ),
      ),
    );
  }

  Widget _headerActionPill({
    required IconData icon,
    required String tooltip,
    required VoidCallback onTap,
  }) {
    return Tooltip(
      message: tooltip,
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: onTap,
        child: Container(
          width: 36,
          height: 36,
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.16),
            borderRadius: BorderRadius.circular(12),
          ),
          child: Icon(icon, color: Colors.white, size: 19),
        ),
      ),
    );
  }
}

class MediCoreResponsiveStats extends StatelessWidget {
  final List<Widget> children;
  const MediCoreResponsiveStats({super.key, required this.children});

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        if (constraints.maxWidth < 600) {
          // 2-column grid on mobile for clean, scannable KPI cards
          final rows = <Widget>[];
          for (int i = 0; i < children.length; i += 2) {
            final hasSecond = i + 1 < children.length;
            rows.add(
              Padding(
                padding: EdgeInsets.only(bottom: i + 2 < children.length ? 10 : 0),
                child: Row(
                  children: [
                    Expanded(child: children[i]),
                    if (hasSecond) ...[
                      const SizedBox(width: 10),
                      Expanded(child: children[i + 1]),
                    ] else
                      const Spacer(),
                  ],
                ),
              ),
            );
          }
          return Column(children: rows);
        }
        return Row(
          children: [
            for (int i = 0; i < children.length; i++) ...[
              Expanded(child: children[i]),
              if (i < children.length - 1) const SizedBox(width: 12),
            ],
          ],
        );
      },
    );
  }
}

class MediCoreStatCard extends StatelessWidget {
  final String label;
  final String value;
  final IconData icon;
  final Color color;

  const MediCoreStatCard({
    super.key,
    required this.label,
    required this.value,
    required this.icon,
    this.color = AppColors.primary,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: const Color(0xFFE6ECF4)),
        boxShadow: [
          BoxShadow(
            color: color.withValues(alpha: 0.08),
            blurRadius: 18,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      child: Stack(
        children: [
          Positioned(
            right: -14,
            top: -14,
            child: Container(
              width: 54,
              height: 54,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: color.withValues(alpha: 0.06),
              ),
            ),
          ),
          Row(
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    colors: [color, color.withValues(alpha: 0.78)],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                  borderRadius: BorderRadius.circular(14),
                  boxShadow: [
                    BoxShadow(
                      color: color.withValues(alpha: 0.25),
                      blurRadius: 10,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: Icon(icon, color: Colors.white, size: 21),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      value,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.w800,
                        color: Color(0xFF102A43),
                        letterSpacing: -0.3,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      label,
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: Color(0xFF627D98),
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class MediCoreBadge extends StatelessWidget {
  final String text;
  final Color color;

  const MediCoreBadge({super.key, required this.text, this.color = AppColors.primary});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.10),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: color.withValues(alpha: 0.22)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 6,
            height: 6,
            decoration: BoxDecoration(color: color, shape: BoxShape.circle),
          ),
          const SizedBox(width: 5),
          Text(
            text,
            style: TextStyle(color: color, fontSize: 11.5, fontWeight: FontWeight.w700),
          ),
        ],
      ),
    );
  }
}

class MediCoreEmptyState extends StatelessWidget {
  final IconData icon;
  final String message;

  const MediCoreEmptyState({super.key, required this.icon, required this.message});

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(28),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 28),
          decoration: AppDecor.card,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                padding: const EdgeInsets.all(18),
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    colors: [
                      AppColors.primary.withValues(alpha: 0.12),
                      AppColors.accent.withValues(alpha: 0.08),
                    ],
                  ),
                  shape: BoxShape.circle,
                ),
                child: Icon(icon, size: 38, color: AppColors.primary),
              ),
              const SizedBox(height: 14),
              Text(
                message,
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontSize: 14.5,
                  fontWeight: FontWeight.w600,
                  color: Color(0xFF486581),
                  height: 1.4,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
