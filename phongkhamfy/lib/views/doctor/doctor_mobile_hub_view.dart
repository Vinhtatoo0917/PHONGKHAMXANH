import 'package:flutter/material.dart';
import '../../services/hospital_api_service.dart';
import '../../widgets/staff_hr_sheet.dart';
import '../hospital/hospital_modules.dart';

class DoctorMobileHubView extends StatefulWidget {
  const DoctorMobileHubView({super.key});

  @override
  State<DoctorMobileHubView> createState() => _DoctorMobileHubViewState();
}

class _DoctorMobileHubViewState extends State<DoctorMobileHubView> with SingleTickerProviderStateMixin {
  late TabController _tab;
  List<Map<String, dynamic>> _alerts = [];
  bool _loading = true;

  final _maLkCtrl = TextEditingController();
  final _icdCtrl = TextEditingController(text: 'J00');
  final _boSungCtrl = TextEditingController();
  final _cdhaIdCtrl = TextEditingController();
  final _cdhaNhanXetCtrl = TextEditingController();

  @override
  void initState() {
    super.initState();
    _tab = TabController(length: 4, vsync: this);
    _loadAlerts();
  }

  @override
  void dispose() {
    _tab.dispose();
    _maLkCtrl.dispose();
    _icdCtrl.dispose();
    _boSungCtrl.dispose();
    _cdhaIdCtrl.dispose();
    _cdhaNhanXetCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadAlerts() async {
    setState(() => _loading = true);
    try {
      final res = await HospitalApiService.get('/bacsi/critical-alerts');
      if (!mounted) return;
      setState(() {
        _alerts = List<Map<String, dynamic>>.from(res['data'] ?? []);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _snack(Map<String, dynamic> res) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(res['message']?.toString() ?? ''),
        backgroundColor: res['success'] == true ? Colors.green : Colors.red,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Bác sĩ Mobile MediCore'),
        backgroundColor: Colors.teal.shade700,
        foregroundColor: Colors.white,
        actions: const [StaffHrActionButton()],
        bottom: TabBar(
          controller: _tab,
          isScrollable: true,
          labelColor: Colors.white,
          unselectedLabelColor: Colors.white70,
          tabs: const [
            Tab(icon: Icon(Icons.campaign), text: 'Gọi số & Critical'),
            Tab(icon: Icon(Icons.verified), text: 'Ký HS & Đọc CĐHA'),
            Tab(icon: Icon(Icons.bed), text: 'Nội trú'),
            Tab(icon: Icon(Icons.emergency), text: 'Cấp cứu'),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tab,
        children: [
          Column(
            children: [
              Padding(
                padding: const EdgeInsets.all(16),
                child: SizedBox(
                  width: double.infinity,
                  child: ElevatedButton.icon(
                    onPressed: () async {
                      final res = await HospitalApiService.post('/bacsi/hang-doi/goi-tiep-theo');
                      _snack(res);
                    },
                    icon: const Icon(Icons.record_voice_over),
                    label: const Text('Gọi bệnh nhân tiếp theo (Tỉ lệ 1 ưu tiên : 2 thường)'),
                    style: ElevatedButton.styleFrom(backgroundColor: Colors.teal, foregroundColor: Colors.white),
                  ),
                ),
              ),
              const Divider(),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16),
                child: Row(
                  children: [
                    Text('Cảnh báo Critical Value (${_alerts.length})', style: const TextStyle(fontWeight: FontWeight.bold)),
                    const Spacer(),
                    IconButton(onPressed: _loadAlerts, icon: const Icon(Icons.refresh)),
                  ],
                ),
              ),
              Expanded(
                child: _loading
                    ? const Center(child: CircularProgressIndicator())
                    : _alerts.isEmpty
                        ? const Center(child: Text('Không có cảnh báo giá trị nguy hiểm chưa xác nhận.'))
                        : ListView.builder(
                            padding: const EdgeInsets.all(12),
                            itemCount: _alerts.length,
                            itemBuilder: (_, i) {
                              final a = _alerts[i];
                              return Card(
                                color: Colors.red.shade50,
                                child: ListTile(
                                  leading: const Icon(Icons.warning, color: Colors.red),
                                  title: Text('${a['TenBenhNhan']} • Phiếu #${a['MaPhieu']}'),
                                  subtitle: Text('STT: ${a['SoThuTu'] ?? '-'} | Mức: ${a['muc_uu_tien']}'),
                                  trailing: ElevatedButton(
                                    onPressed: () async {
                                      final res = await HospitalApiService.post('/bacsi/phieu-chi-dinh/${a['MaPhieu']}/acknowledge');
                                      _snack(res);
                                      _loadAlerts();
                                    },
                                    child: const Text('ACK'),
                                  ),
                                ),
                              );
                            },
                          ),
              ),
            ],
          ),
          SingleChildScrollView(
            padding: const EdgeInsets.all(16),
            child: Column(
              children: [
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        const Text('Khóa / Ký điện tử Hồ sơ bệnh án', style: TextStyle(fontWeight: FontWeight.bold)),
                        const SizedBox(height: 10),
                        TextField(controller: _maLkCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Mã Lịch khám', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 8),
                        TextField(controller: _icdCtrl, decoration: const InputDecoration(labelText: 'Mã ICD-10 chính (bắt buộc khi ký)', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton(
                                onPressed: () async {
                                  final id = int.tryParse(_maLkCtrl.text.trim());
                                  if (id != null) _snack(await HospitalApiService.post('/bacsi/ho-so/$id/lock'));
                                },
                                child: const Text('Khóa hồ sơ'),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: ElevatedButton(
                                onPressed: () async {
                                  final id = int.tryParse(_maLkCtrl.text.trim());
                                  if (id != null) {
                                    _snack(await HospitalApiService.post('/bacsi/ho-so/$id/ky', {
                                      'ma_icd10_chinh': _icdCtrl.text.trim(),
                                    }));
                                  }
                                },
                                child: const Text('Ký hồ sơ'),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        TextField(controller: _boSungCtrl, decoration: const InputDecoration(labelText: 'Ghi chú bổ sung sau ký', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 8),
                        OutlinedButton(
                          onPressed: () async {
                            final id = int.tryParse(_maLkCtrl.text.trim());
                            if (id != null) {
                              _snack(await HospitalApiService.post('/bacsi/ho-so/$id/bo-sung', {
                                'noi_dung': _boSungCtrl.text.trim(),
                              }));
                            }
                          },
                          child: const Text('Thêm ghi chú bổ sung'),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        const Text('Bác sĩ CĐHA đọc phim & ký', style: TextStyle(fontWeight: FontWeight.bold)),
                        const SizedBox(height: 10),
                        TextField(controller: _cdhaIdCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'MaChiTietPhieu', border: OutlineInputBorder(), isDense: true)),
                        const SizedBox(height: 8),
                        TextField(controller: _cdhaNhanXetCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Nhận xét đọc phim', border: OutlineInputBorder())),
                        const SizedBox(height: 10),
                        ElevatedButton(
                          onPressed: () async {
                            final id = int.tryParse(_cdhaIdCtrl.text.trim());
                            if (id != null) {
                              _snack(await HospitalApiService.post('/can-lam-sang/cdha/$id/ky-doc-phim', {
                                'nhan_xet_bs_cdha': _cdhaNhanXetCtrl.text.trim(),
                              }));
                            }
                          },
                          child: const Text('Ký kết quả CĐHA'),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
          const InpatientPanel(canOrderAndDischarge: true),
          const EmergencyPanel(canUpdateOutcome: true),
        ],
      ),
    );
  }
}
