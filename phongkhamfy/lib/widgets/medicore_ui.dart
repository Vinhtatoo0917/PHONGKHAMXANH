import 'package:flutter/material.dart';
import '../theme/app_theme.dart';
import 'notification_bell_button.dart';

class MediCoreNavItem {
  final IconData icon;
  final String label;
  const MediCoreNavItem({required this.icon, required this.label});
}

/// Responsive shell adapting smoothly across Mobile (<640), Tablet (640-1023), and Desktop (>=1024).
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
  int _index = 0;

  @override
  Widget build(BuildContext context) {
    final width = MediaQuery.of(context).size.width;
    final isDesktop = width >= 1024;
    final isTablet = width >= 640 && width < 1024;

    final bodyContent = AnimatedSwitcher(
      duration: const Duration(milliseconds: 220),
      switchInCurve: Curves.easeOutCubic,
      switchOutCurve: Curves.easeInCubic,
      child: KeyedSubtree(
        key: ValueKey<int>(_index),
        child: widget.pages[_index],
      ),
    );

    if (isDesktop || isTablet) {
      return Scaffold(
        backgroundColor: AppColors.bg,
        body: Row(
          children: [
            if (isDesktop)
              Container(
                width: 256,
                decoration: const BoxDecoration(
                  color: AppColors.surface,
                  border: Border(right: BorderSide(color: AppColors.separator)),
                ),
                child: Column(
                  children: [
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.fromLTRB(20, 24, 20, 20),
                      decoration: BoxDecoration(
                        gradient: LinearGradient(
                          colors: [widget.accentColor, AppColors.accent],
                          begin: Alignment.topLeft,
                          end: Alignment.bottomRight,
                        ),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.all(8),
                                decoration: BoxDecoration(
                                  color: Colors.white.withValues(alpha: 0.2),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: const Icon(Icons.local_hospital_rounded, color: Colors.white, size: 22),
                              ),
                              const SizedBox(width: 10),
                              const Expanded(
                                child: Text(
                                  'MediCore',
                                  style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800, letterSpacing: 0.4),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 12),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                            decoration: BoxDecoration(
                              color: Colors.white.withValues(alpha: 0.22),
                              borderRadius: BorderRadius.circular(20),
                            ),
                            child: Text(
                              widget.roleLabel,
                              style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w600),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),
                    Expanded(
                      child: ListView.builder(
                        padding: const EdgeInsets.symmetric(horizontal: 12),
                        itemCount: widget.navItems.length,
                        itemBuilder: (_, i) {
                          final item = widget.navItems[i];
                          final selected = i == _index;
                          return AnimatedContainer(
                            duration: const Duration(milliseconds: 180),
                            margin: const EdgeInsets.only(bottom: 4),
                            decoration: BoxDecoration(
                              color: selected ? widget.accentColor.withValues(alpha: 0.12) : Colors.transparent,
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: ListTile(
                              dense: true,
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                              leading: Icon(item.icon, size: 20, color: selected ? widget.accentColor : AppColors.subLabel),
                              title: Text(
                                item.label,
                                style: TextStyle(
                                  fontSize: 14,
                                  fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
                                  color: selected ? widget.accentColor : AppColors.label2,
                                ),
                              ),
                              onTap: () => setState(() => _index = i),
                            ),
                          );
                        },
                      ),
                    ),
                    if (widget.onLogout != null)
                      Padding(
                        padding: const EdgeInsets.all(14),
                        child: SizedBox(
                          width: double.infinity,
                          child: OutlinedButton.icon(
                            onPressed: widget.onLogout,
                            icon: const Icon(Icons.logout_rounded, size: 18, color: AppColors.danger),
                            label: const Text('Đăng xuất', style: TextStyle(color: AppColors.danger)),
                            style: OutlinedButton.styleFrom(
                              side: BorderSide(color: AppColors.danger.withValues(alpha: 0.3)),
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
                  child: CircleAvatar(
                    backgroundColor: widget.accentColor,
                    foregroundColor: Colors.white,
                    child: const Icon(Icons.local_hospital_rounded, size: 20),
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
                    .map((e) => NavigationRailDestination(icon: Icon(e.icon), label: Text(e.label, style: const TextStyle(fontSize: 11))))
                    .toList(),
              ),
            Expanded(
              child: Column(
                children: [
                  Container(
                    height: 62,
                    padding: const EdgeInsets.symmetric(horizontal: 24),
                    decoration: const BoxDecoration(
                      color: AppColors.surface,
                      border: Border(bottom: BorderSide(color: AppColors.separator)),
                    ),
                    child: Row(
                      children: [
                        Flexible(child: Text(widget.title, style: AppText.headline, overflow: TextOverflow.ellipsis)),
                        const SizedBox(width: 10),
                        MediCoreBadge(text: widget.navItems[_index].label, color: widget.accentColor),
                        const Spacer(),
                        if (widget.extraActions != null) ...widget.extraActions!,
                        NotificationBellButton(iconColor: widget.accentColor),
                        if (widget.onRefresh != null)
                          IconButton(
                            onPressed: widget.onRefresh,
                            icon: Icon(Icons.refresh_rounded, color: widget.accentColor),
                            tooltip: 'Làm mới dữ liệu',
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

    // Mobile (< 640px)
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(widget.title, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
            Text(widget.roleLabel, style: const TextStyle(fontSize: 11, color: Colors.white70)),
          ],
        ),
        backgroundColor: widget.accentColor,
        foregroundColor: Colors.white,
        elevation: 0,
        actions: [
          if (widget.extraActions != null) ...widget.extraActions!,
          const NotificationBellButton(iconColor: Colors.white),
          if (widget.onRefresh != null)
            IconButton(onPressed: widget.onRefresh, icon: const Icon(Icons.refresh_rounded)),
          if (widget.onLogout != null)
            IconButton(onPressed: widget.onLogout, icon: const Icon(Icons.logout_rounded)),
        ],
      ),
      body: bodyContent,
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) => setState(() => _index = i),
        backgroundColor: AppColors.surface,
        indicatorColor: widget.accentColor.withValues(alpha: 0.14),
        destinations: widget.navItems
            .map((e) => NavigationDestination(icon: Icon(e.icon), label: e.label))
            .toList(),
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
          return Column(
            children: children
                .map((c) => Padding(padding: const EdgeInsets.only(bottom: 10), child: c))
                .toList(),
          );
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
      padding: const EdgeInsets.all(16),
      decoration: AppDecor.card,
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(icon, color: color, size: 22),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(value, style: AppText.title3.copyWith(fontWeight: FontWeight.w800)),
                const SizedBox(height: 2),
                Text(label, style: AppText.caption, maxLines: 1, overflow: TextOverflow.ellipsis),
              ],
            ),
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
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        text,
        style: TextStyle(color: color, fontSize: 12, fontWeight: FontWeight.w600),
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
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                color: AppColors.primary.withValues(alpha: 0.08),
                shape: BoxShape.circle,
              ),
              child: Icon(icon, size: 40, color: AppColors.primary.withValues(alpha: 0.7)),
            ),
            const SizedBox(height: 14),
            Text(message, textAlign: TextAlign.center, style: AppText.subhead.copyWith(color: AppColors.subLabel)),
          ],
        ),
      ),
    );
  }
}
