import 'package:flutter/material.dart';
import '../../services/hospital_api_service.dart';
import '../../services/hospital_print_service.dart';
import 'ket_qua_kham_chi_tiet_view.dart';

class SoKhamBenhView extends StatefulWidget {
  final int? maBenhNhan;
  const SoKhamBenhView({super.key, this.maBenhNhan});

  @override
  State<SoKhamBenhView> createState() => _SoKhamBenhViewState();
}

class _SoKhamBenhViewState extends State<SoKhamBenhView> {
  static const _navyDark = Color(0xFF072E54);
  static const _navyMid = Color(0xFF0B557A);
  static const _tealBright = Color(0xFF0E7C94);
  static const _brandBlue = Color(0xFF0F4C81);
  static const _surfaceBg = Color(0xFFF3F6FA);
  static const _inkPrimary = Color(0xFF0F172A);
  static const _inkMuted = Color(0xFF64748B);
  static const _emerald = Color(0xFF059669);

  static const _bloodTypes = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];
  static const _quickConditions = ['Không có', 'Tăng huyết áp', 'Tiểu đường', 'Hen phế quản', 'Bệnh tim mạch', 'Viêm dạ dày'];
  static const _quickAllergies = ['Không dị ứng', 'Dị ứng kháng sinh', 'Dị ứng hải sản', 'Dị ứng phấn hoa', 'Dị ứng thuốc giảm đau'];

  final _searchCtrl = TextEditingController();

  bool _loading = true;
  String? _error;
  int? _activePatientId;
  String _visitFilter = 'all'; // all | completed | active
  String _searchQuery = '';

  List<Map<String, dynamic>> _profiles = [];
  Map<String, dynamic>? _book;
  Map<String, dynamic>? _patient;
  List<Map<String, dynamic>> _visits = [];

  @override
  void initState() {
    super.initState();
    _activePatientId = widget.maBenhNhan;
    _initLoad();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _initLoad() async {
    try {
      final pRes = await HospitalApiService.get('/benhnhan/ho-so').catchError((_) => <String, dynamic>{});
      if (mounted && pRes['data'] is List) {
        _profiles = List<Map<String, dynamic>>.from(
          (pRes['data'] as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
        );
      }
    } catch (_) {}
    await _loadBook();
  }

  Future<void> _loadBook() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final path = _activePatientId != null
          ? '/so-kham-benh/benh-nhan/$_activePatientId'
          : '/so-kham-benh/cua-toi';
      final res = await HospitalApiService.get(path);
      if (!mounted) return;
      if (res['success'] == true && res['data'] is Map) {
        final data = Map<String, dynamic>.from(res['data'] as Map);
        final pt = data['benh_nhan'] is Map ? Map<String, dynamic>.from(data['benh_nhan'] as Map) : null;
        setState(() {
          _book = data['so_kham_benh'] is Map ? Map<String, dynamic>.from(data['so_kham_benh'] as Map) : null;
          _patient = pt;
          _activePatientId ??= int.tryParse('${pt?['MaBenhNhan'] ?? ''}');
          _visits = List<Map<String, dynamic>>.from(
            (data['lich_su_kham'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
          );
          _loading = false;
        });
      } else {
        setState(() {
          _error = res['message']?.toString() ?? 'Không tải được sổ khám bệnh.';
          _loading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = 'Lỗi kết nối: ${e.toString().replaceFirst('Exception: ', '')}';
          _loading = false;
        });
      }
    }
  }

  String _fmtDate(dynamic raw) {
    final s = raw?.toString().trim() ?? '';
    if (s.length < 10) return s;
    final p = s.substring(0, 10).split('-');
    return p.length == 3 ? '${p[2]}/${p[1]}/${p[0]}' : s;
  }

  void _showSnack(String msg, {bool isError = false, bool isSuccess = false}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        behavior: SnackBarBehavior.floating,
        backgroundColor: isError ? const Color(0xFFDC2626) : (isSuccess ? _emerald : _brandBlue),
      ),
    );
  }

  List<Map<String, dynamic>> get _filteredVisits {
    final q = _searchQuery.trim().toLowerCase();
    return _visits.where((v) {
      final st = v['TrangThai']?.toString() ?? '';
      if (_visitFilter == 'completed' && st != 'completed') return false;
      if (_visitFilter == 'active' && (st == 'completed' || st == 'cancelled' || st == 'rejected' || st == 'vang_mat' || st == 'no-show')) return false;
      if (_visitFilter == 'cancelled' && st != 'cancelled' && st != 'rejected' && st != 'vang_mat' && st != 'no-show') return false;

      if (q.isNotEmpty) {
        final bs = (v['TenBacSi']?.toString() ?? '').toLowerCase();
        final ck = (v['ChuyenKhoa']?.toString() ?? '').toLowerCase();
        final cd = (v['ChanDoan']?.toString() ?? '').toLowerCase();
        final icd = (v['ma_icd10_chinh']?.toString() ?? '').toLowerCase();
        final maLk = '#${v['MaLichKham'] ?? ''}'.toLowerCase();
        if (!bs.contains(q) && !ck.contains(q) && !cd.contains(q) && !icd.contains(q) && !maLk.contains(q)) {
          return false;
        }
      }
      return true;
    }).toList();
  }

  Future<void> _openEditBookSheet() async {
    if (_patient == null) return;
    final maBn = _patient!['MaBenhNhan'];
    String selectedBlood = _book?['nhom_mau']?.toString().trim() ?? '';
    final tienSuCtrl = TextEditingController(text: _book?['tien_su_benh']?.toString() ?? '');
    final diUngCtrl = TextEditingController(text: _book?['tien_su_di_ung']?.toString() ?? '');
    final lienHeCtrl = TextEditingController(text: _book?['nguoi_lien_he_khan']?.toString() ?? '');
    final sdtCtrl = TextEditingController(text: _book?['sdt_khan_cap']?.toString() ?? '');
    bool saving = false;

    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 440, maxHeight: 710),
            child: Container(
              margin: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
              decoration: const BoxDecoration(color: Colors.white, borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Padding(
                    padding: const EdgeInsets.fromLTRB(20, 14, 20, 10),
                    child: Column(
                      children: [
                        Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(4))),
                        const SizedBox(height: 12),
                        const Row(
                          children: [
                            Icon(Icons.edit_note_rounded, color: _brandBlue, size: 22),
                            SizedBox(width: 8),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text('Cập nhật thông tin y tế nền', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: _inkPrimary)),
                                  Text('Đồng bộ trực tiếp với Bác sĩ & Y tá khi thăm khám', style: TextStyle(fontSize: 11.5, color: _emerald, fontWeight: FontWeight.w600)),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const Divider(height: 1),
                  Flexible(
                    child: SingleChildScrollView(
                      padding: const EdgeInsets.fromLTRB(18, 14, 18, 16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('Nhóm máu:', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _inkPrimary)),
                          const SizedBox(height: 8),
                          Wrap(
                            spacing: 7,
                            runSpacing: 7,
                            children: _bloodTypes.map((bt) {
                              final picked = selectedBlood == bt;
                              return GestureDetector(
                                onTap: () => setS(() => selectedBlood = picked ? '' : bt),
                                child: Container(
                                  width: 48,
                                  padding: const EdgeInsets.symmetric(vertical: 8),
                                  alignment: Alignment.center,
                                  decoration: BoxDecoration(
                                    color: picked ? const Color(0xFFDC2626) : _surfaceBg,
                                    borderRadius: BorderRadius.circular(11),
                                    border: Border.all(color: picked ? const Color(0xFFDC2626) : const Color(0xFFE2E8F0)),
                                  ),
                                  child: Text(bt, style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: picked ? Colors.white : _inkPrimary)),
                                ),
                              );
                            }).toList(),
                          ),
                          const SizedBox(height: 14),
                          const Text('Tiền sử bệnh nền:', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _inkPrimary)),
                          const SizedBox(height: 6),
                          Wrap(
                            spacing: 6,
                            runSpacing: 6,
                            children: _quickConditions.map((c) => _quickTag(c, () {
                                  setS(() {
                                    if (c == 'Không có') {
                                      tienSuCtrl.text = c;
                                    } else if (!tienSuCtrl.text.contains(c)) {
                                      tienSuCtrl.text = tienSuCtrl.text.trim().isEmpty || tienSuCtrl.text.trim() == 'Không có'
                                          ? c
                                          : '${tienSuCtrl.text.trim()}, $c';
                                    }
                                  });
                                })).toList(),
                          ),
                          const SizedBox(height: 8),
                          TextField(
                            controller: tienSuCtrl,
                            maxLines: 2,
                            decoration: InputDecoration(
                              hintText: 'VD: Tăng huyết áp 3 năm, đái tháo đường tuýp 2...',
                              hintStyle: const TextStyle(fontSize: 12.5, color: _inkMuted),
                              filled: true,
                              fillColor: _surfaceBg,
                              border: OutlineInputBorder(borderRadius: BorderRadius.circular(13), borderSide: BorderSide.none),
                            ),
                          ),
                          const SizedBox(height: 14),
                          const Text('Tiền sử dị ứng (thuốc / thực phẩm):', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _inkPrimary)),
                          const SizedBox(height: 6),
                          Wrap(
                            spacing: 6,
                            runSpacing: 6,
                            children: _quickAllergies.map((a) => _quickTag(a, () {
                                  setS(() {
                                    if (a == 'Không dị ứng') {
                                      diUngCtrl.text = a;
                                    } else if (!diUngCtrl.text.contains(a)) {
                                      diUngCtrl.text = diUngCtrl.text.trim().isEmpty || diUngCtrl.text.trim() == 'Không dị ứng'
                                          ? a
                                          : '${diUngCtrl.text.trim()}, $a';
                                    }
                                  });
                                })).toList(),
                          ),
                          const SizedBox(height: 8),
                          TextField(
                            controller: diUngCtrl,
                            maxLines: 2,
                            decoration: InputDecoration(
                              hintText: 'VD: Dị ứng Penicillin, dị ứng hải sản...',
                              hintStyle: const TextStyle(fontSize: 12.5, color: _inkMuted),
                              filled: true,
                              fillColor: _surfaceBg,
                              border: OutlineInputBorder(borderRadius: BorderRadius.circular(13), borderSide: BorderSide.none),
                            ),
                          ),
                          const SizedBox(height: 14),
                          const Text('Liên hệ khẩn cấp:', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _inkPrimary)),
                          const SizedBox(height: 8),
                          TextField(
                            controller: lienHeCtrl,
                            decoration: InputDecoration(
                              labelText: 'Họ tên người thân',
                              prefixIcon: const Icon(Icons.person_outline_rounded, size: 18),
                              filled: true,
                              fillColor: _surfaceBg,
                              border: OutlineInputBorder(borderRadius: BorderRadius.circular(13), borderSide: BorderSide.none),
                            ),
                          ),
                          const SizedBox(height: 10),
                          TextField(
                            controller: sdtCtrl,
                            keyboardType: TextInputType.phone,
                            decoration: InputDecoration(
                              labelText: 'Số điện thoại khẩn cấp',
                              prefixIcon: const Icon(Icons.phone_outlined, size: 18),
                              filled: true,
                              fillColor: _surfaceBg,
                              border: OutlineInputBorder(borderRadius: BorderRadius.circular(13), borderSide: BorderSide.none),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.fromLTRB(18, 10, 18, 20),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.05), blurRadius: 8, offset: const Offset(0, -2))],
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: OutlinedButton(
                            onPressed: saving ? null : () => Navigator.pop(ctx, false),
                            style: OutlinedButton.styleFrom(
                              padding: const EdgeInsets.symmetric(vertical: 13),
                              side: const BorderSide(color: Color(0xFFCBD5E1)),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                            ),
                            child: const Text('Hủy', style: TextStyle(fontWeight: FontWeight.w700, color: _inkPrimary)),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          flex: 2,
                          child: FilledButton(
                            onPressed: saving
                                ? null
                                : () async {
                                    setS(() => saving = true);
                                    try {
                                      final res = await HospitalApiService.put(
                                        '/so-kham-benh/benh-nhan/$maBn',
                                        {
                                          'nhom_mau': selectedBlood.isEmpty ? null : selectedBlood,
                                          'tien_su_benh': tienSuCtrl.text.trim().isEmpty ? null : tienSuCtrl.text.trim(),
                                          'tien_su_di_ung': diUngCtrl.text.trim().isEmpty ? null : diUngCtrl.text.trim(),
                                          'nguoi_lien_he_khan': lienHeCtrl.text.trim().isEmpty ? null : lienHeCtrl.text.trim(),
                                          'sdt_khan_cap': sdtCtrl.text.trim().isEmpty ? null : sdtCtrl.text.trim(),
                                        },
                                      );
                                      if (!ctx.mounted) return;
                                      if (res['success'] == true) {
                                        Navigator.pop(ctx, true);
                                      } else {
                                        setS(() => saving = false);
                                        _showSnack(res['message']?.toString() ?? 'Cập nhật thất bại', isError: true);
                                      }
                                    } catch (e) {
                                      if (ctx.mounted) setS(() => saving = false);
                                      _showSnack('Lỗi: $e', isError: true);
                                    }
                                  },
                            style: FilledButton.styleFrom(
                              backgroundColor: _brandBlue,
                              padding: const EdgeInsets.symmetric(vertical: 13),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                            ),
                            child: saving
                                ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                                : const Text('Lưu thông tin sổ', style: TextStyle(fontWeight: FontWeight.w800)),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );

    Future<void>.delayed(const Duration(milliseconds: 1200), () {
      tienSuCtrl.dispose();
      diUngCtrl.dispose();
      lienHeCtrl.dispose();
      sdtCtrl.dispose();
    });

    if (saved == true) {
      _showSnack('Đã cập nhật Sổ khám bệnh thành công', isSuccess: true);
      await _loadBook();
    }
  }

  Widget _quickTag(String text, VoidCallback onTap) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
        decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(14), border: Border.all(color: const Color(0xFFE2E8F0))),
        child: Text(text, style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: _inkPrimary)),
      ),
    );
  }

  void _printBookSummary() {
    if (_book == null || _patient == null) return;
    final fullName = '${_patient?['ho'] ?? ''} ${_patient?['ten'] ?? ''}'.trim();
    HospitalPrintService.printDocument(
      context,
      title: 'TÓM TẮT SỔ KHÁM BỆNH ĐIỆN TỬ (${_book!['ma_so_kham']})',
      fields: [
        ('Mã sổ khám', '${_book!['ma_so_kham'] ?? ''}'),
        ('Họ và tên', fullName),
        ('Ngày sinh', _fmtDate(_patient?['ngaysinh'])),
        ('Số thẻ BHYT', '${_patient?['BHYT'] ?? 'Chưa có'}'),
        ('Nhóm máu', '${_book!['nhom_mau'] ?? 'Chưa rõ'}'),
        ('Tiền sử bệnh nền', '${_book!['tien_su_benh'] ?? 'Chưa ghi nhận'}'),
        ('Tiền sử dị ứng', '${_book!['tien_su_di_ung'] ?? 'Chưa ghi nhận'}'),
        ('Liên hệ khẩn cấp', '${_book!['nguoi_lien_he_khan'] ?? '-'} (${_book!['sdt_khan_cap'] ?? '-'})'),
      ],
      listHeader: const ['Ngày khám', 'Chuyên khoa / BS', 'Chẩn đoán (ICD-10)'],
      listRows: _visits
          .map((v) => [
                _fmtDate(v['Ngay']),
                '${v['ChuyenKhoa'] ?? ''} • BS. ${v['TenBacSi'] ?? ''}',
                '${v['ChanDoan'] ?? 'Chưa kết luận'}${v['ma_icd10_chinh'] != null ? ' (${v['ma_icd10_chinh']})' : ''}',
              ])
          .toList(),
    );
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // BUILD
  // ═══════════════════════════════════════════════════════════════════════════
  @override
  Widget build(BuildContext context) {
    final visits = _filteredVisits;
    return Scaffold(
      backgroundColor: _surfaceBg,
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: Container(
            color: _surfaceBg,
            child: Column(
              children: [
                _buildHeader(),
                if (_profiles.length > 1)
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 10, 16, 2),
                    child: _buildProfileSwitcher(),
                  ),
                Expanded(
                  child: _loading
                      ? const Center(child: CircularProgressIndicator(color: _brandBlue))
                      : _error != null
                          ? Center(
                              child: Padding(
                                padding: const EdgeInsets.all(24),
                                child: Column(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Text(_error!, textAlign: TextAlign.center, style: const TextStyle(color: _inkPrimary)),
                                    const SizedBox(height: 12),
                                    FilledButton(onPressed: _loadBook, style: FilledButton.styleFrom(backgroundColor: _brandBlue), child: const Text('Thử lại')),
                                  ],
                                ),
                              ),
                            )
                          : _book == null
                              ? const Center(child: Text('Không tìm thấy sổ khám bệnh.', style: TextStyle(color: _inkMuted)))
                              : RefreshIndicator(
                                  color: _brandBlue,
                                  onRefresh: _loadBook,
                                  child: ListView(
                                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
                                    children: [
                                      _buildHealthIdCard(),
                                      const SizedBox(height: 14),
                                      _buildMedicalBackgroundCard(),
                                      const SizedBox(height: 18),
                                      _buildHistoryHeader(),
                                      const SizedBox(height: 10),
                                      if (visits.isEmpty)
                                        Container(
                                          padding: const EdgeInsets.all(24),
                                          decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(18), border: Border.all(color: const Color(0xFFE2E8F0))),
                                          child: const Center(
                                            child: Text('Chưa có lượt khám nào phù hợp trong sổ.', style: TextStyle(fontSize: 13, color: _inkMuted)),
                                          ),
                                        )
                                      else
                                        ...visits.map(_buildVisitCard),
                                    ],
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

  Widget _buildHeader() {
    return Container(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [_navyDark, _navyMid, _tealBright],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(24)),
      ),
      child: SafeArea(
        bottom: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(8, 8, 10, 14),
          child: Row(
            children: [
              IconButton(
                onPressed: () {
                  if (Navigator.canPop(context)) Navigator.pop(context);
                },
                icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
              ),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Sổ khám bệnh điện tử', style: TextStyle(color: Colors.white, fontSize: 17.5, fontWeight: FontWeight.w800)),
                    Text('Hồ sơ sức khỏe & Lịch sử điều trị trọn đời', style: TextStyle(color: Colors.white70, fontSize: 11.5)),
                  ],
                ),
              ),
              if (HospitalPrintService.canPrint && _book != null)
                IconButton(
                  onPressed: _printBookSummary,
                  tooltip: 'In tóm tắt sổ',
                  icon: const Icon(Icons.print_rounded, color: Colors.white, size: 21),
                ),
              IconButton(
                onPressed: _book != null ? _openEditBookSheet : null,
                tooltip: 'Cập nhật tiền sử',
                icon: const Icon(Icons.edit_rounded, color: Colors.white, size: 21),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildProfileSwitcher() {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: SizedBox(
        height: 36,
        child: ListView.separated(
          scrollDirection: Axis.horizontal,
          itemCount: _profiles.length,
          separatorBuilder: (_, _) => const SizedBox(width: 8),
          itemBuilder: (_, i) {
            final p = _profiles[i];
            final id = int.tryParse('${p['MaBenhNhan'] ?? ''}');
            final active = _activePatientId == id;
            final name = '${p['ho'] ?? ''} ${p['ten'] ?? ''}'.trim();
            return GestureDetector(
              onTap: () {
                if (id != null && _activePatientId != id) {
                  setState(() => _activePatientId = id);
                  _loadBook();
                }
              },
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 12),
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  color: active ? _brandBlue : Colors.white,
                  borderRadius: BorderRadius.circular(18),
                  border: Border.all(color: active ? _brandBlue : const Color(0xFFE2E8F0)),
                ),
                child: Text(name, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: active ? Colors.white : _inkPrimary)),
              ),
            );
          },
        ),
      ),
    );
  }

  Widget _buildHealthIdCard() {
    final fullName = '${_patient?['ho'] ?? ''} ${_patient?['ten'] ?? ''}'.trim();
    final nhomMau = _book?['nhom_mau']?.toString().trim() ?? '';
    final bhyt = _patient?['BHYT']?.toString().trim() ?? '';
    final dob = _fmtDate(_patient?['ngaysinh']);
    final gender = _patient?['gioitinh']?.toString() ?? '';

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [_navyDark, Color(0xFF0E5A8A), _tealBright],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(22),
        boxShadow: [BoxShadow(color: _navyDark.withValues(alpha: 0.22), blurRadius: 16, offset: const Offset(0, 6))],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.18), borderRadius: BorderRadius.circular(10)),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.menu_book_rounded, color: Colors.white, size: 14),
                    const SizedBox(width: 5),
                    Text('${_book!['ma_so_kham'] ?? ''}', style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w800)),
                  ],
                ),
              ),
              const Spacer(),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(color: const Color(0xFFFEE2E2), borderRadius: BorderRadius.circular(10)),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.bloodtype_rounded, size: 14, color: Color(0xFFDC2626)),
                    const SizedBox(width: 4),
                    Text(
                      nhomMau.isNotEmpty ? 'Nhóm máu $nhomMau' : 'Chưa rõ nhóm máu',
                      style: const TextStyle(color: Color(0xFFB91C1C), fontSize: 11.5, fontWeight: FontWeight.w800),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          Text(
            fullName.isNotEmpty ? fullName : (_patient?['sdt']?.toString() ?? 'Bệnh nhân'),
            style: const TextStyle(color: Colors.white, fontSize: 19, fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 4),
          Text(
            '${dob.isNotEmpty ? 'NS: $dob' : ''}${gender.isNotEmpty ? ' • $gender' : ''} • Cấp sổ: ${_fmtDate(_book!['ngay_cap'])}',
            style: const TextStyle(color: Colors.white70, fontSize: 12),
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.13), borderRadius: BorderRadius.circular(12)),
            child: Row(
              children: [
                const Icon(Icons.verified_user_outlined, color: Color(0xFF6EE7B7), size: 16),
                const SizedBox(width: 7),
                Expanded(
                  child: Text(
                    bhyt.isNotEmpty ? 'Thẻ BHYT: $bhyt' : 'Chưa liên kết thẻ BHYT',
                    style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w700),
                  ),
                ),
                Text('${_visits.length} lượt khám', style: const TextStyle(color: Colors.white70, fontSize: 11.5, fontWeight: FontWeight.w700)),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMedicalBackgroundCard() {
    final tienSu = _book?['tien_su_benh']?.toString().trim() ?? '';
    final diUng = _book?['tien_su_di_ung']?.toString().trim() ?? '';
    final lienHe = _book?['nguoi_lien_he_khan']?.toString().trim() ?? '';
    final sdtKhan = _book?['sdt_khan_cap']?.toString().trim() ?? '';
    final hasAllergyWarning = diUng.isNotEmpty && !diUng.toLowerCase().contains('không');

    return Container(
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.medical_information_outlined, size: 19, color: _brandBlue),
              const SizedBox(width: 7),
              const Expanded(
                child: Text('Thông tin y tế nền', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
              ),
              TextButton.icon(
                onPressed: _openEditBookSheet,
                icon: const Icon(Icons.edit_outlined, size: 15),
                label: const Text('Cập nhật', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                style: TextButton.styleFrom(foregroundColor: _brandBlue, visualDensity: VisualDensity.compact, padding: const EdgeInsets.symmetric(horizontal: 6)),
              ),
            ],
          ),
          const SizedBox(height: 8),
          _bgRow(Icons.monitor_heart_outlined, 'Tiền sử bệnh nền', tienSu.isNotEmpty ? tienSu : 'Chưa ghi nhận', _brandBlue),
          const SizedBox(height: 8),
          _bgRow(
            Icons.warning_amber_rounded,
            'Tiền sử dị ứng',
            diUng.isNotEmpty ? diUng : 'Chưa ghi nhận',
            hasAllergyWarning ? const Color(0xFFDC2626) : _emerald,
            highlightBg: hasAllergyWarning ? const Color(0xFFFEF2F2) : null,
          ),
          const SizedBox(height: 8),
          _bgRow(
            Icons.emergency_outlined,
            'Liên hệ khẩn cấp',
            (lienHe.isNotEmpty || sdtKhan.isNotEmpty) ? '$lienHe${sdtKhan.isNotEmpty ? ' • $sdtKhan' : ''}' : 'Chưa cập nhật',
            const Color(0xFF0D9488),
          ),
        ],
      ),
    );
  }

  Widget _bgRow(IconData icon, String label, String value, Color color, {Color? highlightBg}) {
    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(color: highlightBg ?? _surfaceBg, borderRadius: BorderRadius.circular(12)),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 17, color: color),
          const SizedBox(width: 9),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(label, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: _inkMuted)),
                const SizedBox(height: 2),
                Text(value, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: highlightBg != null ? const Color(0xFFB91C1C) : _inkPrimary)),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildHistoryHeader() {
    final completedCount = _visits.where((v) => v['TrangThai'] == 'completed').length;
    final cancelledCount = _visits.where((v) {
      final s = v['TrangThai']?.toString() ?? '';
      return s == 'cancelled' || s == 'rejected' || s == 'vang_mat' || s == 'no-show';
    }).length;
    final activeCount = _visits.length - completedCount - cancelledCount;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Expanded(
              child: Text('Lịch sử các lần khám (${_visits.length})', style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
            ),
          ],
        ),
        const SizedBox(height: 10),
        TextField(
          controller: _searchCtrl,
          onChanged: (v) => setState(() => _searchQuery = v),
          style: const TextStyle(fontSize: 13),
          decoration: InputDecoration(
            hintText: 'Tìm chẩn đoán, ICD-10, bác sĩ, chuyên khoa...',
            hintStyle: const TextStyle(fontSize: 12.5, color: _inkMuted),
            prefixIcon: const Icon(Icons.search_rounded, size: 19, color: _inkMuted),
            isDense: true,
            filled: true,
            fillColor: Colors.white,
            contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
            enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
          ),
        ),
        const SizedBox(height: 8),
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: Row(
            children: [
              _visitFilterPill('all', 'Tất cả (${_visits.length})'),
              const SizedBox(width: 7),
              _visitFilterPill('completed', 'Hoàn tất ($completedCount)'),
              const SizedBox(width: 7),
              _visitFilterPill('active', 'Đang xử lý ($activeCount)'),
              if (cancelledCount > 0) ...[
                const SizedBox(width: 7),
                _visitFilterPill('cancelled', 'Đã hủy ($cancelledCount)'),
              ],
            ],
          ),
        ),
      ],
    );
  }

  Widget _visitFilterPill(String key, String label) {
    final active = _visitFilter == key;
    return GestureDetector(
      onTap: () => setState(() => _visitFilter = key),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 6),
        decoration: BoxDecoration(
          color: active ? _brandBlue : Colors.white,
          borderRadius: BorderRadius.circular(18),
          border: Border.all(color: active ? _brandBlue : const Color(0xFFE2E8F0)),
        ),
        child: Text(label, style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: active ? Colors.white : _inkPrimary)),
      ),
    );
  }

  Widget _buildVisitCard(Map<String, dynamic> v) {
    final maLk = int.tryParse('${v['MaLichKham'] ?? ''}');
    final st = v['TrangThai']?.toString() ?? '';
    final isDone = st == 'completed';
    final statusColor = isDone ? _emerald : (st == 'cancelled' ? const Color(0xFFDC2626) : _brandBlue);
    final statusLabel = isDone ? 'Hoàn tất' : (st == 'examining' ? 'Đang khám' : (st == 'cancelled' ? 'Đã hủy' : 'Đang xử lý'));
    final drugs = (v['don_thuoc'] is List ? v['don_thuoc'] as List : [])
        .whereType<Map>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
    final labs = (v['can_lam_sang'] is List ? v['can_lam_sang'] as List : [])
        .whereType<Map>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
    final hasVitals = v['nhiet_do'] != null || v['huyet_ap_tam_thu'] != null || v['spo2'] != null;

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: const Color(0xFFE2E8F0)),
        boxShadow: [BoxShadow(color: _inkPrimary.withValues(alpha: 0.035), blurRadius: 10, offset: const Offset(0, 3))],
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(18),
        onTap: maLk != null
            ? () => Navigator.push(context, MaterialPageRoute(builder: (_) => KetQuaKhamChiTietView(maLichKham: maLk)))
            : null,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(color: statusColor.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(8)),
                    child: Text('$statusLabel • #${v['MaLichKham']}', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: statusColor)),
                  ),
                  const Spacer(),
                  Text(_fmtDate(v['Ngay']), style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: _inkMuted)),
                ],
              ),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(v['ChuyenKhoa']?.toString() ?? 'Khám chuyên khoa', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _inkPrimary)),
                        const SizedBox(height: 2),
                        Text('BS. ${v['TenBacSi'] ?? ''}${v['TenPhong'] != null ? ' • ${v['TenPhong']}' : ''}', style: const TextStyle(fontSize: 12, color: _inkMuted)),
                      ],
                    ),
                  ),
                  const Icon(Icons.chevron_right_rounded, color: _brandBlue),
                ],
              ),
              const SizedBox(height: 9),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(12)),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        const Text('Chẩn đoán: ', style: TextStyle(fontSize: 12, color: _inkMuted, fontWeight: FontWeight.w600)),
                        Expanded(
                          child: Text(
                            v['ChanDoan']?.toString() ?? 'Chưa cập nhật kết luận',
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: _inkPrimary),
                          ),
                        ),
                        if (v['ma_icd10_chinh'] != null)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                            decoration: BoxDecoration(color: const Color(0xFFE0F2FE), borderRadius: BorderRadius.circular(6)),
                            child: Text('${v['ma_icd10_chinh']}', style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: _brandBlue)),
                          ),
                      ],
                    ),
                    if (hasVitals) ...[
                      const SizedBox(height: 5),
                      Text(
                        'Sinh hiệu: ${v['nhiet_do'] != null ? '${v['nhiet_do']}°C' : ''}'
                        '${v['huyet_ap_tam_thu'] != null ? ' • HA ${v['huyet_ap_tam_thu']}/${v['huyet_ap_tam_truong'] ?? '-'}' : ''}'
                        '${v['spo2'] != null ? ' • SpO2 ${v['spo2']}%' : ''}'
                        '${v['bmi'] != null ? ' • BMI ${v['bmi']}' : ''}',
                        style: const TextStyle(fontSize: 11.5, color: _inkMuted),
                      ),
                    ],
                  ],
                ),
              ),
              const SizedBox(height: 9),
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: [
                  if (drugs.isNotEmpty) _countChip(Icons.medication_outlined, '${drugs.length} thuốc', _brandBlue),
                  if (labs.isNotEmpty) _countChip(Icons.biotech_outlined, '${labs.length} CLS', const Color(0xFF0D9488)),
                  if (v['ngay_tai_kham'] != null) _countChip(Icons.event_repeat_rounded, 'Tái khám: ${_fmtDate(v['ngay_tai_kham'])}', const Color(0xFFD97706)),
                  _countChip(Icons.open_in_new_rounded, 'Xem chi tiết lần khám', _brandBlue, filled: true),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _countChip(IconData icon, String label, Color color, {bool filled = false}) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: filled ? color.withValues(alpha: 0.12) : _surfaceBg,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 13, color: color),
          const SizedBox(width: 4),
          Text(label, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: color)),
        ],
      ),
    );
  }
}
