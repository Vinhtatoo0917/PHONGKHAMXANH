import 'package:flutter/material.dart';
import '../../config/api_config.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';

class QuanLyBannerView extends StatefulWidget {
  const QuanLyBannerView({super.key});

  @override
  State<QuanLyBannerView> createState() => _QuanLyBannerViewState();
}

class _QuanLyBannerViewState extends State<QuanLyBannerView> {
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _banners = [];

  static const _presetImages = [
    '/images/banners/banner_1.jpg',
    '/images/banners/banner_2.jpg',
    '/images/banners/banner_3.jpg',
    '/images/banners/banner_4.jpg',
  ];

  static const _colorPresets = [
    '#0F4C81',
    '#0D9488',
    '#16A34A',
    '#EA580C',
    '#7C3AED',
    '#DC2626',
  ];

  static const _actionOptions = {
    'dat_lich': 'Mở Đặt lịch khám',
    'bang_gia': 'Mở Bảng giá dịch vụ',
    'ai_tu_van': 'Mở Trợ lý AI tư vấn',
    'goi_cap_cuu': 'Mở Gọi cấp cứu SOS',
  };

  @override
  void initState() {
    super.initState();
    _loadBanners();
  }

  String _resolveUrl(String path) {
    if (path.startsWith('http://') || path.startsWith('https://')) return path;
    final clean = path.startsWith('/') ? path : '/$path';
    return '${ApiConfig.baseUrl}$clean';
  }

  Widget _buildBannerImage(String path, Color fallbackColor) {
    final p = path.trim();
    if (p.startsWith('/images/banners/banner_') && p.endsWith('.jpg')) {
      final file = p.split('/').last;
      return Image.asset(
        'assets/banners/$file',
        fit: BoxFit.cover,
        errorBuilder: (_, _, _) => Container(color: fallbackColor),
      );
    }
    if (p.isEmpty) return Container(color: fallbackColor);
    return Image.network(
      _resolveUrl(p),
      fit: BoxFit.cover,
      cacheWidth: 960,
      gaplessPlayback: true,
      errorBuilder: (_, _, _) => Container(
        color: fallbackColor,
        alignment: Alignment.center,
        child: const Icon(Icons.image_outlined, color: Colors.white54, size: 36),
      ),
    );
  }

  Color _hexToColor(String hex) {
    final cleaned = hex.replaceAll('#', '').trim();
    if (cleaned.length == 6) {
      return Color(int.tryParse('FF$cleaned', radix: 16) ?? 0xFF0F4C81);
    }
    return const Color(0xFF0F4C81);
  }

  Future<void> _loadBanners() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await HospitalApiService.get('/admin/banners');
      if (!mounted) return;
      if (res['success'] == true && res['data'] is List) {
        setState(() {
          _banners = List<Map<String, dynamic>>.from(
            (res['data'] as List).map((e) => Map<String, dynamic>.from(e as Map)),
          );
          _loading = false;
        });
      } else {
        setState(() {
          _error = res['message']?.toString() ?? 'Không tải được danh sách banner.';
          _loading = false;
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = 'Lỗi kết nối: $e';
        _loading = false;
      });
    }
  }

  Future<void> _openEditor([Map<String, dynamic>? item]) async {
    final isEdit = item != null;
    final tagCtrl = TextEditingController(text: item?['tag']?.toString() ?? 'ƯU ĐÃI');
    final titleCtrl = TextEditingController(text: item?['tieu_de']?.toString() ?? '');
    final descCtrl = TextEditingController(text: item?['mo_ta']?.toString() ?? '');
    final imageCtrl = TextEditingController(
      text: item?['hinh_anh']?.toString() ?? _presetImages.first,
    );
    final orderCtrl = TextEditingController(
      text: (item?['thu_tu'] ?? (_banners.length + 1)).toString(),
    );
    String selectedColor = item?['mau_nen']?.toString() ?? _colorPresets.first;
    String selectedAction = item?['hanh_dong']?.toString() ?? 'dat_lich';
    bool isActive = item == null
        ? true
        : (item['trang_thai'] == 1 || item['trang_thai'] == true);
    bool saving = false;

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: Text(isEdit ? 'Chỉnh sửa Banner' : 'Tạo Banner mới'),
          content: SizedBox(
            width: 460,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(12),
                    child: AspectRatio(
                      aspectRatio: 16 / 7,
                      child: Stack(
                        fit: StackFit.expand,
                        children: [
                          _buildBannerImage(
                            imageCtrl.text.trim(),
                            _hexToColor(selectedColor),
                          ),
                          Container(
                            decoration: BoxDecoration(
                              gradient: LinearGradient(
                                colors: [
                                  _hexToColor(selectedColor).withValues(alpha: 0.9),
                                  _hexToColor(selectedColor).withValues(alpha: 0.25),
                                ],
                              ),
                            ),
                            padding: const EdgeInsets.all(12),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Text(
                                  tagCtrl.text.trim().isEmpty ? 'ƯU ĐÃI' : tagCtrl.text.trim(),
                                  style: const TextStyle(color: Colors.white70, fontSize: 10, fontWeight: FontWeight.w800),
                                ),
                                Text(
                                  titleCtrl.text.trim().isEmpty ? 'Tiêu đề banner' : titleCtrl.text.trim(),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(color: Colors.white, fontSize: 14, fontWeight: FontWeight.w800),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: tagCtrl,
                    onChanged: (_) => setDlg(() {}),
                    decoration: const InputDecoration(
                      labelText: 'Nhãn nổi bật (VD: ƯU ĐÃI 20%)',
                      border: OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: titleCtrl,
                    onChanged: (_) => setDlg(() {}),
                    decoration: const InputDecoration(
                      labelText: 'Tiêu đề banner *',
                      border: OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: descCtrl,
                    maxLines: 2,
                    decoration: const InputDecoration(
                      labelText: 'Mô tả ngắn',
                      border: OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: imageCtrl,
                    onChanged: (_) => setDlg(() {}),
                    decoration: const InputDecoration(
                      labelText: 'URL hoặc đường dẫn ảnh (/images/banners/...)',
                      border: OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 8),
                  const Text('Chọn nhanh ảnh mẫu có sẵn:', style: AppText.caption),
                  const SizedBox(height: 6),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: _presetImages.map((path) {
                      final selected = imageCtrl.text.trim() == path;
                      return GestureDetector(
                        onTap: () => setDlg(() => imageCtrl.text = path),
                        child: Container(
                          width: 72,
                          height: 40,
                          decoration: BoxDecoration(
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(
                              color: selected ? AppColors.primary : Colors.grey.shade300,
                              width: selected ? 2.5 : 1,
                            ),
                          ),
                          clipBehavior: Clip.antiAlias,
                          child: _buildBannerImage(path, AppColors.primary),
                        ),
                      );
                    }).toList(),
                  ),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<String>(
                    initialValue: _actionOptions.containsKey(selectedAction)
                        ? selectedAction
                        : 'dat_lich',
                    decoration: const InputDecoration(
                      labelText: 'Hành động khi bấm vào banner',
                      border: OutlineInputBorder(),
                    ),
                    items: _actionOptions.entries
                        .map((e) => DropdownMenuItem(value: e.key, child: Text(e.value)))
                        .toList(),
                    onChanged: (v) => setDlg(() => selectedAction = v ?? 'dat_lich'),
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: orderCtrl,
                          keyboardType: TextInputType.number,
                          decoration: const InputDecoration(
                            labelText: 'Thứ tự hiển thị',
                            border: OutlineInputBorder(),
                          ),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: SwitchListTile(
                          contentPadding: EdgeInsets.zero,
                          title: const Text('Hiển thị', style: TextStyle(fontSize: 14)),
                          value: isActive,
                          onChanged: (v) => setDlg(() => isActive = v),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  const Text('Màu phủ nền:', style: AppText.caption),
                  const SizedBox(height: 6),
                  Wrap(
                    spacing: 8,
                    children: _colorPresets.map((hex) {
                      final active = selectedColor.toUpperCase() == hex;
                      return GestureDetector(
                        onTap: () => setDlg(() => selectedColor = hex),
                        child: CircleAvatar(
                          radius: 15,
                          backgroundColor: _hexToColor(hex),
                          child: active
                              ? const Icon(Icons.check, color: Colors.white, size: 16)
                              : null,
                        ),
                      );
                    }).toList(),
                  ),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(
              onPressed: saving ? null : () => Navigator.pop(ctx),
              child: const Text('Hủy'),
            ),
            FilledButton(
              onPressed: saving
                  ? null
                  : () async {
                      if (titleCtrl.text.trim().isEmpty) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(content: Text('Vui lòng nhập tiêu đề banner.')),
                        );
                        return;
                      }
                      setDlg(() => saving = true);
                      try {
                        final payload = {
                          'tag': tagCtrl.text.trim(),
                          'tieu_de': titleCtrl.text.trim(),
                          'mo_ta': descCtrl.text.trim(),
                          'hinh_anh': imageCtrl.text.trim(),
                          'mau_nen': selectedColor,
                          'hanh_dong': selectedAction,
                          'thu_tu': int.tryParse(orderCtrl.text.trim()) ?? 1,
                          'trang_thai': isActive,
                        };
                        final res = isEdit
                            ? await HospitalApiService.post('/admin/banners/${item['id']}', payload)
                            : await HospitalApiService.post('/admin/banners', payload);
                        if (!ctx.mounted) return;
                        Navigator.pop(ctx);
                        if (!mounted) return;
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text(res['message']?.toString() ?? 'Đã lưu banner.')),
                        );
                        if (res['success'] == true) {
                          _loadBanners();
                        }
                      } catch (e) {
                        if (ctx.mounted) setDlg(() => saving = false);
                        if (mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text('Lỗi lưu banner: $e'), backgroundColor: Colors.red),
                          );
                        }
                      }
                    },
              child: Text(saving ? 'Đang lưu...' : 'Lưu banner'),
            ),
          ],
        ),
      ),
    );

    tagCtrl.dispose();
    titleCtrl.dispose();
    descCtrl.dispose();
    imageCtrl.dispose();
    orderCtrl.dispose();
  }

  Future<void> _deleteBanner(Map<String, dynamic> item) async {
    try {
      final res = await HospitalApiService.delete('/admin/banners/${item['id']}');
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res['message']?.toString() ?? 'Đã xóa banner.')),
      );
      if (res['success'] == true) {
        _loadBanners();
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Lỗi xóa banner: $e'), backgroundColor: Colors.red),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: iosAppBar(title: 'Quản lý Banner Quảng Cáo'),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => _openEditor(),
        icon: const Icon(Icons.add_photo_alternate_rounded),
        label: const Text('Thêm banner'),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(_error!, style: AppText.body),
                      const SizedBox(height: 10),
                      FilledButton(onPressed: _loadBanners, child: const Text('Thử lại')),
                    ],
                  ),
                )
              : RefreshIndicator(
                  onRefresh: _loadBanners,
                  child: ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 16, 16, 88),
                    itemCount: _banners.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 12),
                    itemBuilder: (_, idx) {
                      final b = _banners[idx];
                      final active = b['trang_thai'] == 1 || b['trang_thai'] == true;
                      final bg = _hexToColor(b['mau_nen']?.toString() ?? '#0F4C81');
                      return Container(
                        decoration: AppDecor.card,
                        clipBehavior: Clip.antiAlias,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            AspectRatio(
                              aspectRatio: 16 / 6.5,
                              child: Stack(
                                fit: StackFit.expand,
                                children: [
                                  _buildBannerImage(b['hinh_anh']?.toString() ?? '', bg),
                                  Container(
                                    decoration: BoxDecoration(
                                      gradient: LinearGradient(
                                        colors: [
                                          bg.withValues(alpha: 0.88),
                                          bg.withValues(alpha: 0.2),
                                        ],
                                      ),
                                    ),
                                    padding: const EdgeInsets.all(14),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      mainAxisAlignment: MainAxisAlignment.center,
                                      children: [
                                        Text(
                                          b['tag']?.toString() ?? '',
                                          style: const TextStyle(
                                            color: Colors.white70,
                                            fontSize: 11,
                                            fontWeight: FontWeight.w800,
                                          ),
                                        ),
                                        Text(
                                          b['tieu_de']?.toString() ?? '',
                                          style: const TextStyle(
                                            color: Colors.white,
                                            fontSize: 16,
                                            fontWeight: FontWeight.w800,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            Padding(
                              padding: const EdgeInsets.all(12),
                              child: Row(
                                children: [
                                  Expanded(
                                    child: Text(
                                      'Thứ tự: ${b['thu_tu']} • ${active ? 'Đang hiển thị' : 'Đang ẩn'}',
                                      style: AppText.caption,
                                    ),
                                  ),
                                  IconButton(
                                    onPressed: () => _openEditor(b),
                                    icon: const Icon(Icons.edit_rounded, color: AppColors.primary),
                                  ),
                                  IconButton(
                                    onPressed: () => _deleteBanner(b),
                                    icon: const Icon(Icons.delete_outline_rounded, color: Colors.red),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      );
                    },
                  ),
                ),
    );
  }
}
