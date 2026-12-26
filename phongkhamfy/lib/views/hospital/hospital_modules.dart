import 'package:flutter/material.dart';
import '../../services/hospital_api_service.dart';

class EmergencyPanel extends StatefulWidget {
  final bool canUpdateOutcome;
  const EmergencyPanel({super.key, this.canUpdateOutcome = false});

  @override
  State<EmergencyPanel> createState() => _EmergencyPanelState();
}

class _EmergencyPanelState extends State<EmergencyPanel> {
  bool _loading = true;
  List<Map<String, dynamic>> _cases = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    if (!mounted) return;
    setState(() => _loading = true);
    try {
      final res = await HospitalApiService.get('/cap-cuu/danh-sach');
      if (!mounted) return;
      setState(() {
        _cases = List<Map<String, dynamic>>.from(res['data'] ?? []);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Color _triageColor(String? mau) {
    switch (mau) {
      case 'do':
        return Colors.red;
      case 'vang':
        return Colors.amber.shade700;
      case 'xanh':
        return Colors.green;
      default:
        return Colors.black87;
    }
  }

  Future<void> _openIntakeDialog() async {
    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => const _EmergencyIntakeDialog(),
    );
    if (mounted && ok == true) _load();
  }

  Future<void> _openOutcomeDialog(Map<String, dynamic> item) async {
    String kq = item['ket_qua_dieu_tri']?.toString() ?? 'cho_ve';
    final xuTriCtrl = TextEditingController(text: item['xu_tri_ban_dau']?.toString() ?? '');
    final bedIdCtrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => AlertDialog(
          title: Text('Xử trí Cấp cứu #${item['id']}'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              DropdownButtonFormField<String>(
                initialValue: kq,
                decoration: const InputDecoration(labelText: 'Kết quả điều trị', border: OutlineInputBorder()),
                items: const [
                  DropdownMenuItem(value: 'dang_cap_cuu', child: Text('Đang cấp cứu')),
                  DropdownMenuItem(value: 'cho_ve', child: Text('Ổn định - Cho về')),
                  DropdownMenuItem(value: 'nhap_vien', child: Text('Nhập viện nội trú')),
                  DropdownMenuItem(value: 'chuyen_vien', child: Text('Chuyển viện')),
                  DropdownMenuItem(value: 'tu_vong', child: Text('Tử vong')),
                ],
                onChanged: (v) => setS(() => kq = v ?? 'cho_ve'),
              ),
              if (kq == 'nhap_vien') ...[
                const SizedBox(height: 10),
                TextField(
                  controller: bedIdCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(labelText: 'Mã Giường nội trú *', border: OutlineInputBorder()),
                ),
              ],
              const SizedBox(height: 10),
              TextField(
                controller: xuTriCtrl,
                maxLines: 3,
                decoration: const InputDecoration(labelText: 'Xử trí / Ghi chú', border: OutlineInputBorder()),
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
            ElevatedButton(
              onPressed: () async {
                final bedId = int.tryParse(bedIdCtrl.text.trim());
                if (kq == 'nhap_vien' && bedId == null) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('Vui lòng nhập Mã Giường nội trú khi chọn Nhập viện'), backgroundColor: Colors.red),
                  );
                  return;
                }
                try {
                  final res = await HospitalApiService.post('/cap-cuu/${item['id']}/xu-tri', {
                    'xu_tri_ban_dau': xuTriCtrl.text.trim(),
                    'ket_qua_dieu_tri': kq,
                    'MaGiuong': ?bedId,
                  });
                  if (res['success'] == true && ctx.mounted) {
                    Navigator.pop(ctx, true);
                  } else if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(content: Text(res['message']?.toString() ?? 'Không thể lưu xử trí'), backgroundColor: Colors.red),
                    );
                  }
                } catch (e) {
                  if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(content: Text('Lỗi lưu xử trí: $e'), backgroundColor: Colors.red),
                    );
                  }
                }
              },
              child: const Text('Lưu xử trí'),
            ),
          ],
        ),
      ),
    );
    xuTriCtrl.dispose();
    bedIdCtrl.dispose();
    if (mounted && ok == true) _load();
  }

  String _triageLabel(String? mau) {
    switch ((mau ?? '').toLowerCase()) {
      case 'do':
        return 'ĐỎ • Nguy kịch';
      case 'vang':
        return 'VÀNG • Nguy hiểm';
      case 'xanh':
        return 'XANH • Ổn định';
      case 'den':
        return 'ĐEN • Ngưng TH';
      default:
        return (mau ?? 'Khác').toUpperCase();
    }
  }

  String _outcomeLabel(String? st) {
    switch ((st ?? '').toLowerCase()) {
      case 'dang_cap_cuu':
        return 'Đang cấp cứu';
      case 'cho_ve':
        return 'Cho về';
      case 'nhap_vien':
      case 'chuyen_khoa':
        return 'Chuyển nội trú';
      case 'chuyen_vien':
        return 'Chuyển viện';
      case 'tu_vong':
        return 'Tử vong';
      default:
        return st ?? 'Đang theo dõi';
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                children: [
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Danh sách Cấp cứu',
                          style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Color(0xFF102A43)),
                        ),
                        Text(
                          'Ưu tiên: Đỏ → Vàng → Xanh → Đen',
                          style: TextStyle(fontSize: 12, color: Color(0xFF627D98)),
                        ),
                      ],
                    ),
                  ),
                  IconButton(
                    onPressed: _load,
                    icon: const Icon(Icons.refresh_rounded, color: Color(0xFF0A4D7C)),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                  onPressed: _openIntakeDialog,
                  icon: const Icon(Icons.emergency_rounded, size: 18),
                  label: const Text('Tiếp nhận Cấp cứu', style: TextStyle(fontWeight: FontWeight.w700)),
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFFDC2626),
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(vertical: 11),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
              ),
            ],
          ),
        ),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : RefreshIndicator(
                  onRefresh: _load,
                  child: _cases.isEmpty
                      ? ListView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          children: const [
                            SizedBox(height: 80),
                            Center(child: Text('Chưa có ca cấp cứu nào.', style: TextStyle(color: Color(0xFF627D98)))),
                          ],
                        )
                      : ListView.builder(
                          physics: const AlwaysScrollableScrollPhysics(),
                          padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                          itemCount: _cases.length,
                          itemBuilder: (_, i) {
                            final c = _cases[i];
                            final triageColor = _triageColor(c['mau_triage']?.toString());
                            final bedText = c['MaGiuong'] != null
                                ? '${c['TenPhong'] ?? 'Cấp cứu'} - Giường ${c['SoGiuong'] ?? c['MaGiuong']}'
                                : 'Chưa xếp giường';
                            final vitals = <String>[
                              if (c['nhip_tim'] != null) 'Mạch ${c['nhip_tim']}',
                              if (c['huyet_ap_tam_thu'] != null || c['huyet_ap_tam_truong'] != null)
                                'HA ${c['huyet_ap_tam_thu'] ?? '-'}/${c['huyet_ap_tam_truong'] ?? '-'}',
                              if (c['spo2'] != null) 'SpO2 ${c['spo2']}%',
                              if (c['nhiet_do'] != null) '${c['nhiet_do']}°C',
                              if (c['nhip_tho'] != null) 'Thở ${c['nhip_tho']}',
                            ].join(' • ');

                            return Container(
                              margin: const EdgeInsets.only(bottom: 10),
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(18),
                                border: Border.all(color: triageColor.withValues(alpha: 0.30)),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Wrap(
                                    spacing: 6,
                                    runSpacing: 6,
                                    crossAxisAlignment: WrapCrossAlignment.center,
                                    children: [
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                        decoration: BoxDecoration(
                                          color: triageColor,
                                          borderRadius: BorderRadius.circular(20),
                                        ),
                                        child: Text(
                                          _triageLabel(c['mau_triage']?.toString()),
                                          style: const TextStyle(
                                            color: Colors.white,
                                            fontSize: 11,
                                            fontWeight: FontWeight.w800,
                                          ),
                                        ),
                                      ),
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                                        decoration: BoxDecoration(
                                          color: const Color(0xFFF3F6FA),
                                          borderRadius: BorderRadius.circular(20),
                                        ),
                                        child: Text(
                                          _outcomeLabel(c['ket_qua_dieu_tri']?.toString()),
                                          style: const TextStyle(
                                            color: Color(0xFF102A43),
                                            fontSize: 11,
                                            fontWeight: FontWeight.w700,
                                          ),
                                        ),
                                      ),
                                      Text(
                                        'Glasgow ${c['diem_glasgow'] ?? '-'}/15',
                                        style: const TextStyle(
                                          color: Color(0xFF0A4D7C),
                                          fontSize: 11.5,
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 8),
                                  Text(
                                    '${c['TenBenhNhan'] ?? 'Bệnh nhân'} • $bedText',
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      color: Color(0xFF102A43),
                                      fontSize: 15,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                  if (vitals.isNotEmpty) ...[
                                    const SizedBox(height: 4),
                                    Text(
                                      vitals,
                                      style: const TextStyle(color: Color(0xFF0F766E), fontSize: 12.5, fontWeight: FontWeight.w600),
                                    ),
                                  ],
                                  const SizedBox(height: 4),
                                  Text(
                                    '${c['hinh_thuc_den'] != null ? 'Đến: ${c['hinh_thuc_den']} • ' : ''}${c['mo_ta_ban_dau'] ?? ''}',
                                    maxLines: 3,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(color: Color(0xFF627D98), fontSize: 12.5),
                                  ),
                                  if (widget.canUpdateOutcome) ...[
                                    const SizedBox(height: 10),
                                    Align(
                                      alignment: Alignment.centerRight,
                                      child: OutlinedButton(
                                        onPressed: () => _openOutcomeDialog(c),
                                        child: const Text('Xử trí'),
                                      ),
                                    ),
                                  ],
                                ],
                              ),
                            );
                          },
                        ),
                ),
        ),
      ],
    );
  }
}

class _EmergencyIntakeDialog extends StatefulWidget {
  const _EmergencyIntakeDialog();

  @override
  State<_EmergencyIntakeDialog> createState() => _EmergencyIntakeDialogState();
}

class _EmergencyIntakeDialogState extends State<_EmergencyIntakeDialog> {
  String _mau = 'do';
  String _arrival = 'Xe cấp cứu 115';
  int _eye = 4, _verbal = 5, _motor = 6;
  int? _selectedBedId;
  List<Map<String, dynamic>> _beds = [];
  bool _saving = false;

  final _hrCtrl = TextEditingController();
  final _spo2Ctrl = TextEditingController();
  final _sbpCtrl = TextEditingController();
  final _dbpCtrl = TextEditingController();
  final _tempCtrl = TextEditingController();
  final _rrCtrl = TextEditingController();
  final _moTaCtrl = TextEditingController();
  final _xuTriCtrl = TextEditingController();
  final _identCtrl = TextEditingController();
  final _maBnCtrl = TextEditingController();

  @override
  void initState() {
    super.initState();
    _loadBeds();
  }

  Future<void> _loadBeds() async {
    try {
      final res = await HospitalApiService.get('/noi-tru/giuong-trong');
      if (!mounted) return;
      final list = List<Map<String, dynamic>>.from(res['data'] ?? []);
      setState(() {
        _beds = list;
        if (list.isNotEmpty) _selectedBedId = list.first['MaGiuong'] as int?;
      });
    } catch (_) {}
  }

  @override
  void dispose() {
    _hrCtrl.dispose();
    _spo2Ctrl.dispose();
    _sbpCtrl.dispose();
    _dbpCtrl.dispose();
    _tempCtrl.dispose();
    _rrCtrl.dispose();
    _moTaCtrl.dispose();
    _xuTriCtrl.dispose();
    _identCtrl.dispose();
    _maBnCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    setState(() => _saving = true);
    try {
      final res = await HospitalApiService.post('/cap-cuu/tiep-nhan', {
        if (int.tryParse(_maBnCtrl.text.trim()) != null) 'MaBenhNhan': int.parse(_maBnCtrl.text.trim()),
        if (_selectedBedId != null) 'MaGiuong': _selectedBedId,
        'mau_triage': _mau,
        'hinh_thuc_den': _arrival,
        if (_identCtrl.text.trim().isNotEmpty) 'ghi_chu_nhan_dang': _identCtrl.text.trim(),
        if (int.tryParse(_hrCtrl.text.trim()) != null) 'nhip_tim': int.parse(_hrCtrl.text.trim()),
        if (int.tryParse(_spo2Ctrl.text.trim()) != null) 'spo2': int.parse(_spo2Ctrl.text.trim()),
        if (int.tryParse(_sbpCtrl.text.trim()) != null) 'huyet_ap_tam_thu': int.parse(_sbpCtrl.text.trim()),
        if (int.tryParse(_dbpCtrl.text.trim()) != null) 'huyet_ap_tam_truong': int.parse(_dbpCtrl.text.trim()),
        if (double.tryParse(_tempCtrl.text.trim()) != null) 'nhiet_do': double.parse(_tempCtrl.text.trim()),
        if (int.tryParse(_rrCtrl.text.trim()) != null) 'nhip_tho': int.parse(_rrCtrl.text.trim()),
        'glasgow_mo_mat': _eye,
        'glasgow_loi_noi': _verbal,
        'glasgow_van_dong': _motor,
        'mo_ta_ban_dau': _moTaCtrl.text.trim(),
        'xu_tri_ban_dau': _xuTriCtrl.text.trim(),
      });
      if (!mounted) return;
      if (res['success'] == true) {
        Navigator.pop(context, true);
      } else {
        setState(() => _saving = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(res['message']?.toString() ?? 'Không thể tiếp nhận cấp cứu'), backgroundColor: Colors.red),
        );
      }
    } catch (e) {
      if (mounted) {
        setState(() => _saving = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Lỗi tiếp nhận: $e'), backgroundColor: Colors.red),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      top: false,
      child: Align(
        alignment: Alignment.bottomCenter,
        heightFactor: 1.0,
        child: ConstrainedBox(
          constraints: BoxConstraints(
            maxWidth: 520,
            maxHeight: MediaQuery.of(context).size.height * 0.90,
          ),
          child: Container(
            width: double.infinity,
            decoration: const BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
            ),
            padding: EdgeInsets.fromLTRB(
              20,
              14,
              20,
              MediaQuery.of(context).viewInsets.bottom + 20,
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Center(
                  child: Container(
                    width: 40,
                    height: 4,
                    decoration: BoxDecoration(
                      color: const Color(0xFFCBD5E1),
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                const Text(
                  'Tiếp nhận Cấp cứu Triage',
                  style: TextStyle(fontSize: 17.5, fontWeight: FontWeight.w800, color: Color(0xFF102A43)),
                ),
                const SizedBox(height: 12),
                Flexible(
                  child: SingleChildScrollView(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        DropdownButtonFormField<String>(
                          initialValue: _mau,
                          isExpanded: true,
                          decoration: const InputDecoration(labelText: 'Màu phân loại Triage', border: OutlineInputBorder(), isDense: true),
                          items: const [
                            DropdownMenuItem(value: 'do', child: Text('Đỏ - Nguy kịch')),
                            DropdownMenuItem(value: 'vang', child: Text('Vàng - Nguy hiểm')),
                            DropdownMenuItem(value: 'xanh', child: Text('Xanh - Ổn định')),
                            DropdownMenuItem(value: 'den', child: Text('Đen - Tử vong / Ngưng tuần hoàn')),
                          ],
                          onChanged: (v) => setState(() => _mau = v ?? 'do'),
                        ),
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Expanded(
                              child: DropdownButtonFormField<String>(
                                initialValue: _arrival,
                                isExpanded: true,
                                decoration: const InputDecoration(labelText: 'Hình thức đến', border: OutlineInputBorder(), isDense: true),
                                items: const [
                                  DropdownMenuItem(value: 'Xe cấp cứu 115', child: Text('Xe cấp cứu 115')),
                                  DropdownMenuItem(value: 'Người nhà đưa', child: Text('Người nhà đưa')),
                                  DropdownMenuItem(value: 'Công an / Người đi đường', child: Text('Công an / Người đi đường')),
                                  DropdownMenuItem(value: 'Tự đến', child: Text('Tự đến')),
                                ],
                                onChanged: (v) => setState(() => _arrival = v ?? 'Xe cấp cứu 115'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: DropdownButtonFormField<int?>(
                                initialValue: _selectedBedId,
                                isExpanded: true,
                                decoration: const InputDecoration(labelText: 'Giường cấp cứu', border: OutlineInputBorder(), isDense: true),
                                items: [
                                  const DropdownMenuItem<int?>(value: null, child: Text('Chưa xếp giường')),
                                  ..._beds.map((b) => DropdownMenuItem<int?>(
                                        value: b['MaGiuong'] as int?,
                                        child: Text('Giường ${b['SoGiuong'] ?? b['MaGiuong']} (${b['TenPhong'] ?? ''})'),
                                      )),
                                ],
                                onChanged: (v) => setState(() => _selectedBedId = v),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        // 2-column rows so labels never truncate on 430px phones
                        Row(
                          children: [
                            Expanded(child: TextField(controller: _hrCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Mạch (l/p)', border: OutlineInputBorder(), isDense: true))),
                            const SizedBox(width: 10),
                            Expanded(child: TextField(controller: _spo2Ctrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'SpO2 (%)', border: OutlineInputBorder(), isDense: true))),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Expanded(child: TextField(controller: _tempCtrl, keyboardType: const TextInputType.numberWithOptions(decimal: true), decoration: const InputDecoration(labelText: 'Nhiệt độ (°C)', border: OutlineInputBorder(), isDense: true))),
                            const SizedBox(width: 10),
                            Expanded(child: TextField(controller: _rrCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Nhịp thở (l/p)', border: OutlineInputBorder(), isDense: true))),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Expanded(child: TextField(controller: _sbpCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'HA Tâm thu', border: OutlineInputBorder(), isDense: true))),
                            const SizedBox(width: 10),
                            Expanded(child: TextField(controller: _dbpCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'HA Tâm trương', border: OutlineInputBorder(), isDense: true))),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Expanded(
                              child: DropdownButtonFormField<int>(
                                initialValue: _eye,
                                isExpanded: true,
                                decoration: const InputDecoration(labelText: 'Mắt (E)', border: OutlineInputBorder(), isDense: true),
                                items: [1, 2, 3, 4].map((e) => DropdownMenuItem(value: e, child: Text('$e'))).toList(),
                                onChanged: (v) => setState(() => _eye = v ?? 4),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: DropdownButtonFormField<int>(
                                initialValue: _verbal,
                                isExpanded: true,
                                decoration: const InputDecoration(labelText: 'Lời nói (V)', border: OutlineInputBorder(), isDense: true),
                                items: [1, 2, 3, 4, 5].map((e) => DropdownMenuItem(value: e, child: Text('$e'))).toList(),
                                onChanged: (v) => setState(() => _verbal = v ?? 5),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        DropdownButtonFormField<int>(
                          initialValue: _motor,
                          isExpanded: true,
                          decoration: const InputDecoration(labelText: 'Vận động (M)', border: OutlineInputBorder(), isDense: true),
                          items: [1, 2, 3, 4, 5, 6].map((e) => DropdownMenuItem(value: e, child: Text('$e'))).toList(),
                          onChanged: (v) => setState(() => _motor = v ?? 6),
                        ),
                        const SizedBox(height: 8),
                        Text('Tổng điểm Glasgow: ${_eye + _verbal + _motor}/15', style: const TextStyle(fontWeight: FontWeight.bold, color: Color(0xFF0A4D7C))),
                        const SizedBox(height: 10),
                        TextField(controller: _moTaCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Tình trạng / Mô tả ban đầu', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 10),
                        TextField(controller: _xuTriCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Xử trí ban đầu', hintText: 'Thở oxy, truyền dịch...', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 10),
                        TextField(controller: _identCtrl, decoration: const InputDecoration(labelText: 'Nhận dạng (nếu vô danh)', hintText: 'Nam/Nữ, ~tuổi...', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 10),
                        TextField(controller: _maBnCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Mã BN (tùy chọn)', hintText: 'Bỏ trống nếu chưa rõ danh tính', border: OutlineInputBorder(), isDense: true)),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: _saving ? null : () => Navigator.pop(context, false),
                        style: OutlinedButton.styleFrom(
                          padding: const EdgeInsets.symmetric(vertical: 13),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                        ),
                        child: const Text('Hủy'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      flex: 2,
                      child: FilledButton(
                        onPressed: _saving ? null : _submit,
                        style: FilledButton.styleFrom(
                          backgroundColor: const Color(0xFFDC2626),
                          padding: const EdgeInsets.symmetric(vertical: 13),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                        ),
                        child: Text(_saving ? 'Đang lưu...' : 'Tiếp nhận ngay'),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class InpatientPanel extends StatefulWidget {
  final bool canOrderAndDischarge;
  final bool canAdmit;
  final bool canCleanBeds;
  final bool canMonitor;
  const InpatientPanel({
    super.key,
    this.canOrderAndDischarge = false,
    this.canAdmit = false,
    this.canCleanBeds = false,
    this.canMonitor = true,
  });

  @override
  State<InpatientPanel> createState() => _InpatientPanelState();
}

class _InpatientPanelState extends State<InpatientPanel> {
  bool _loading = true;
  List<Map<String, dynamic>> _inpatients = [];
  List<Map<String, dynamic>> _beds = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    if (!mounted) return;
    setState(() => _loading = true);
    try {
      final res1 = await HospitalApiService.get('/noi-tru/danh-sach');
      final res2 = await HospitalApiService.get('/noi-tru/giuong-trong');
      if (!mounted) return;
      setState(() {
        _inpatients = List<Map<String, dynamic>>.from(res1['data'] ?? []);
        _beds = List<Map<String, dynamic>>.from(res2['data'] ?? []);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openMonitorDialog(int maNhapVien) async {
    final tinhTrangCtrl = TextEditingController();
    final ghiChuCtrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Ghi nhật ký điều dưỡng - Nhập viện #$maNhapVien'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(controller: tinhTrangCtrl, decoration: const InputDecoration(labelText: 'Tình trạng bệnh nhân', border: OutlineInputBorder())),
            const SizedBox(height: 10),
            TextField(controller: ghiChuCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Ghi chú', border: OutlineInputBorder())),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
          ElevatedButton(
            onPressed: () async {
              try {
                final res = await HospitalApiService.post('/noi-tru/$maNhapVien/theo-doi', {
                  'TinhTrang': tinhTrangCtrl.text.trim(),
                  'GhiChu': ghiChuCtrl.text.trim(),
                });
                if (res['success'] == true && ctx.mounted) {
                  Navigator.pop(ctx, true);
                } else if (mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text(res['message']?.toString() ?? 'Không thể lưu theo dõi'), backgroundColor: Colors.red),
                  );
                }
              } catch (e) {
                if (mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text('Lỗi: $e'), backgroundColor: Colors.red),
                  );
                }
              }
            },
            child: const Text('Lưu theo dõi'),
          ),
        ],
      ),
    );
    tinhTrangCtrl.dispose();
    ghiChuCtrl.dispose();
    if (ok == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Đã ghi nhật ký theo dõi'), backgroundColor: Colors.green));
    }
  }

  Future<void> _openAdmitDialog() async {
    final lkCtrl = TextEditingController();
    final bedCtrl = TextEditingController();
    final lyDoCtrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Nhập viện & Phân giường'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(controller: lkCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Mã Lịch khám', border: OutlineInputBorder())),
            const SizedBox(height: 10),
            TextField(controller: bedCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Mã Giường trống', border: OutlineInputBorder())),
            const SizedBox(height: 10),
            TextField(controller: lyDoCtrl, decoration: const InputDecoration(labelText: 'Lý do nhập viện', border: OutlineInputBorder())),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
            ElevatedButton(
              onPressed: () async {
                try {
                  final res = await HospitalApiService.post('/noi-tru/nhap-vien', {
                    'MaLichKham': int.tryParse(lkCtrl.text.trim()),
                    'MaGiuong': int.tryParse(bedCtrl.text.trim()),
                    'LyDo': lyDoCtrl.text.trim(),
                  });
                  if (res['success'] == true && ctx.mounted) {
                    Navigator.pop(ctx, true);
                  } else if (ctx.mounted) {
                    ScaffoldMessenger.of(ctx).showSnackBar(
                      SnackBar(content: Text((res['message'] ?? 'Không thể nhập viện').toString())),
                    );
                  }
                } catch (e) {
                  if (ctx.mounted) {
                    ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text('Lỗi: $e')));
                  }
                }
              },
              child: const Text('Xác nhận nhập viện'),
            ),
          ],
        ),
      );
    lkCtrl.dispose();
    bedCtrl.dispose();
    lyDoCtrl.dispose();
    if (ok == true && mounted) _load();
  }

  Future<void> _openOrderDialog(int maNhapVien) async {
    String loai = 'thuoc';
    final noiDungCtrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => AlertDialog(
          title: Text('Ra y lệnh nội trú #$maNhapVien'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              DropdownButtonFormField<String>(
                initialValue: loai,
                decoration: const InputDecoration(labelText: 'Loại y lệnh', border: OutlineInputBorder()),
                items: const [
                  DropdownMenuItem(value: 'thuoc', child: Text('Thuốc')),
                  DropdownMenuItem(value: 'xet_nghiem', child: Text('Xét nghiệm')),
                  DropdownMenuItem(value: 'che_do_an', child: Text('Chế độ ăn')),
                  DropdownMenuItem(value: 'theo_doi', child: Text('Theo dõi')),
                ],
                onChanged: (v) => setS(() => loai = v ?? 'thuoc'),
              ),
              const SizedBox(height: 10),
              TextField(controller: noiDungCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Nội dung y lệnh', border: OutlineInputBorder())),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
            ElevatedButton(
              onPressed: () async {
                try {
                  final res = await HospitalApiService.post('/noi-tru/$maNhapVien/y-lenh', {
                    'loai_y_lenh': loai,
                    'noi_dung': noiDungCtrl.text.trim(),
                  });
                  if (res['success'] == true && ctx.mounted) {
                    Navigator.pop(ctx, true);
                  } else if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(content: Text(res['message']?.toString() ?? 'Không thể lưu y lệnh'), backgroundColor: Colors.red),
                    );
                  }
                } catch (e) {
                  if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(content: Text('Lỗi: $e'), backgroundColor: Colors.red),
                    );
                  }
                }
              },
              child: const Text('Lưu y lệnh'),
            ),
          ],
        ),
      ),
    );
    noiDungCtrl.dispose();
    if (ok == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Đã tạo y lệnh nội trú'), backgroundColor: Colors.green));
    }
  }

  Future<void> _openCleanBedDialog() async {
    final bedCtrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Hoàn tất vệ sinh giường (Chờ vệ sinh → Trống)'),
        content: TextField(controller: bedCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Mã Giường', border: OutlineInputBorder())),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
          ElevatedButton(
            onPressed: () async {
              final id = int.tryParse(bedCtrl.text.trim());
              if (id == null) return;
              try {
                final res = await HospitalApiService.post('/noi-tru/giuong/$id/hoan-tat-ve-sinh');
                if (res['success'] == true && ctx.mounted) {
                  Navigator.pop(ctx, true);
                } else if (ctx.mounted) {
                  ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text((res['message'] ?? 'Không thể xác nhận vệ sinh').toString())));
                }
              } catch (e) {
                if (ctx.mounted) {
                  ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text('Lỗi: $e')));
                }
              }
            },
            child: const Text('Xác nhận sạch'),
          ),
        ],
      ),
    );
    bedCtrl.dispose();
    if (ok == true) _load();
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'Quản lý Nội trú',
                          style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Color(0xFF102A43)),
                        ),
                        Text(
                          '${_inpatients.length} đang nằm • ${_beds.length} giường trống',
                          style: const TextStyle(fontSize: 12.5, color: Color(0xFF627D98), fontWeight: FontWeight.w600),
                        ),
                      ],
                    ),
                  ),
                  IconButton(
                    onPressed: _load,
                    icon: const Icon(Icons.refresh_rounded, color: Color(0xFF0A4D7C)),
                  ),
                ],
              ),
              if (widget.canCleanBeds || widget.canAdmit) ...[
                const SizedBox(height: 8),
                Wrap(
                  spacing: 8,
                  runSpacing: 6,
                  children: [
                    if (widget.canCleanBeds)
                      OutlinedButton.icon(
                        onPressed: _openCleanBedDialog,
                        icon: const Icon(Icons.cleaning_services_rounded, size: 17),
                        label: const Text('Vệ sinh giường'),
                      ),
                    if (widget.canAdmit)
                      FilledButton.icon(
                        onPressed: _openAdmitDialog,
                        icon: const Icon(Icons.local_hospital_rounded, size: 17),
                        label: const Text('Nhập viện'),
                      ),
                  ],
                ),
              ],
            ],
          ),
        ),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : RefreshIndicator(
                  onRefresh: _load,
                  child: _inpatients.isEmpty
                      ? ListView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          children: const [
                            SizedBox(height: 80),
                            Center(child: Text('Hiện không có bệnh nhân nội trú nào.', style: TextStyle(color: Color(0xFF627D98)))),
                          ],
                        )
                      : ListView.builder(
                          physics: const AlwaysScrollableScrollPhysics(),
                          padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                          itemCount: _inpatients.length,
                          itemBuilder: (_, i) {
                            final item = _inpatients[i];
                            return Container(
                              margin: const EdgeInsets.only(bottom: 10),
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(18),
                                border: Border.all(color: const Color(0xFFE6ECF4)),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Expanded(
                                        child: Text(
                                          '${item['TenBenhNhan'] ?? 'Bệnh nhân'}',
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(
                                            color: Color(0xFF102A43),
                                            fontSize: 15,
                                            fontWeight: FontWeight.w800,
                                          ),
                                        ),
                                      ),
                                      const SizedBox(width: 8),
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
                                        decoration: BoxDecoration(
                                          color: const Color(0xFFE6F0F8),
                                          borderRadius: BorderRadius.circular(20),
                                        ),
                                        child: Text(
                                          '${item['TenPhong'] ?? 'Phòng ?'} • G.${item['MaGiuong'] ?? '-'}',
                                          style: const TextStyle(
                                            color: Color(0xFF0A4D7C),
                                            fontSize: 11,
                                            fontWeight: FontWeight.w700,
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 5),
                                  Text(
                                    'Lý do: ${item['LyDo'] ?? '-'}',
                                    maxLines: 3,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(color: Color(0xFF627D98), fontSize: 12.5),
                                  ),
                                  if (widget.canMonitor || widget.canOrderAndDischarge) ...[
                                    const SizedBox(height: 10),
                                    Wrap(
                                      spacing: 8,
                                      runSpacing: 6,
                                      children: [
                                        if (widget.canMonitor)
                                          OutlinedButton(
                                            onPressed: () => _openMonitorDialog(item['MaNhapVien']),
                                            child: const Text('Theo dõi'),
                                          ),
                                        if (widget.canOrderAndDischarge) ...[
                                          OutlinedButton(
                                            onPressed: () => _openOrderDialog(item['MaNhapVien']),
                                            child: const Text('Y lệnh'),
                                          ),
                                          FilledButton(
                                            onPressed: () async {
                                              try {
                                                final res = await HospitalApiService.post('/noi-tru/${item['MaNhapVien']}/xuat-vien', {
                                                  'TinhTrangRaVien': 'Ổn định',
                                                  'kieu_xuat_vien': 'khoi_phuc',
                                                });
                                        if (!context.mounted) return;
                                        ScaffoldMessenger.of(context).showSnackBar(
                                          SnackBar(
                                            content: Text(res['message']?.toString() ?? 'Đã xử lý xuất viện'),
                                            backgroundColor: res['success'] == true ? Colors.green : Colors.red,
                                          ),
                                        );
                                        if (res['success'] == true) _load();
                                      } catch (e) {
                                        if (context.mounted) {
                                          ScaffoldMessenger.of(context).showSnackBar(
                                            SnackBar(content: Text('Lỗi xuất viện: $e'), backgroundColor: Colors.red),
                                          );
                                        }
                                      }
                                    },
                                    child: const Text('Xuất viện'),
                                  ),
                                ],
                              ],
                            ),
                          ],
                        ],
                      ),
                    );
                  },
                ),
              ),
        ),
      ],
    );
  }
}
