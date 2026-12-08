import 'package:flutter/material.dart';
import '../../services/hospital_api_service.dart';

class BhytXmlView extends StatefulWidget {
  const BhytXmlView({super.key});

  @override
  State<BhytXmlView> createState() => _BhytXmlViewState();
}

class _BhytXmlViewState extends State<BhytXmlView> {
  final _cardCtrl = TextEditingController(text: 'TE1012024123456');
  final _hoaDonCtrl = TextEditingController();
  final _mucHuongCtrl = TextEditingController(text: '80');
  String _tuyen = 'dung_tuyen';
  final _thangCtrl = TextEditingController(
    text: '${DateTime.now().year}-${DateTime.now().month.toString().padLeft(2, '0')}',
  );
  String? _xmlOutput;

  void _snack(String msg, bool ok) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(msg), backgroundColor: ok ? Colors.green : Colors.red),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('BHYT & Quyết toán XML'),
        backgroundColor: Colors.teal,
        foregroundColor: Colors.white,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text('1. Kiểm tra thẻ BHYT (15 ký tự)', style: TextStyle(fontWeight: FontWeight.bold)),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _cardCtrl,
                            decoration: const InputDecoration(labelText: 'Số thẻ BHYT', border: OutlineInputBorder(), isDense: true),
                          ),
                        ),
                        const SizedBox(width: 8),
                        ElevatedButton(
                          onPressed: () async {
                            final res = await HospitalApiService.post('/bhyt/kiem-tra-the', {
                              'so_the_bhyt': _cardCtrl.text.trim(),
                            });
                            final pct = res['data']?['muc_huong_phan_tram'];
                            if (pct != null) _mucHuongCtrl.text = '$pct';
                            _snack('${res['message']} (Mức hưởng: ${pct ?? '-'}%)', res['success'] == true);
                          },
                          child: const Text('Kiểm tra'),
                        ),
                      ],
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
                    const Text('2. Áp dụng BHYT vào hóa đơn', style: TextStyle(fontWeight: FontWeight.bold)),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _hoaDonCtrl,
                            keyboardType: TextInputType.number,
                            decoration: const InputDecoration(labelText: 'Mã Hóa đơn', border: OutlineInputBorder(), isDense: true),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: TextField(
                            controller: _mucHuongCtrl,
                            keyboardType: TextInputType.number,
                            decoration: const InputDecoration(labelText: 'Mức hưởng (%)', border: OutlineInputBorder(), isDense: true),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    DropdownButtonFormField<String>(
                      initialValue: _tuyen,
                      decoration: const InputDecoration(labelText: 'Tuyến KCB', border: OutlineInputBorder(), isDense: true),
                      items: const [
                        DropdownMenuItem(value: 'dung_tuyen', child: Text('Đúng tuyến (1.0)')),
                        DropdownMenuItem(value: 'trai_tuyen_huyen', child: Text('Trái tuyến huyện (0.7)')),
                        DropdownMenuItem(value: 'trai_tuyen_tinh', child: Text('Trái tuyến tỉnh (0.6)')),
                        DropdownMenuItem(value: 'trai_tuyen_tw', child: Text('Trái tuyến TW (0.4)')),
                      ],
                      onChanged: (v) => setState(() => _tuyen = v ?? 'dung_tuyen'),
                    ),
                    const SizedBox(height: 10),
                    ElevatedButton(
                      onPressed: () async {
                        final id = int.tryParse(_hoaDonCtrl.text.trim());
                        if (id == null) return;
                        final res = await HospitalApiService.post('/cashier/invoices/$id/ap-dung-bhyt', {
                          'tuyen_kcb': _tuyen,
                          'muc_huong': int.tryParse(_mucHuongCtrl.text.trim()) ?? 80,
                        });
                        _snack(res['message']?.toString() ?? '', res['success'] == true);
                      },
                      child: const Text('Áp dụng BHYT'),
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
                    const Text('3. Xuất XML quyết toán BHYT hàng tháng', style: TextStyle(fontWeight: FontWeight.bold)),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _thangCtrl,
                            decoration: const InputDecoration(labelText: 'Kỳ quyết toán (YYYY-MM)', border: OutlineInputBorder(), isDense: true),
                          ),
                        ),
                        const SizedBox(width: 8),
                        ElevatedButton(
                          onPressed: () async {
                            try {
                              final xml = await HospitalApiService.getRaw('/cashier/bhyt/quyet-toan-xml?thang=${_thangCtrl.text.trim()}');
                              setState(() => _xmlOutput = xml);
                            } catch (e) {
                              _snack('Lỗi xuất XML: $e', false);
                            }
                          },
                          child: const Text('Xuất XML'),
                        ),
                      ],
                    ),
                    if (_xmlOutput != null) ...[
                      const SizedBox(height: 10),
                      Container(
                        padding: const EdgeInsets.all(10),
                        color: Colors.grey.shade100,
                        child: SelectableText(_xmlOutput!, style: const TextStyle(fontFamily: 'monospace', fontSize: 12)),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
