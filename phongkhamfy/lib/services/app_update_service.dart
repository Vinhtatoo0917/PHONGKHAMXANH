import 'dart:convert';
import 'dart:io' show Platform;
import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:http/http.dart' as http;
import 'package:open_filex/open_filex.dart';
import 'package:path_provider/path_provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../config/api_config.dart';

class AppUpdateService {
  static const String currentVersion = String.fromEnvironment(
    'APP_VERSION',
    defaultValue: '1.0.43',
  );
  static const int currentBuildNumber = int.fromEnvironment(
    'APP_BUILD_NUMBER',
    defaultValue: 44,
  );

  static String get versionLabel =>
      'v$currentVersion (build $currentBuildNumber)';

  static bool _checkedThisSession = false;

  static Future<void> checkForUpdate({
    bool forceCheck = false,
    bool showUpToDateToast = false,
  }) async {
    if (kIsWeb || !Platform.isAndroid) {
      if (showUpToDateToast) {
        Get.snackbar(
          'Phiên bản ứng dụng',
          'Đang dùng $versionLabel',
          snackPosition: SnackPosition.BOTTOM,
        );
      }
      return;
    }
    if (_checkedThisSession && !forceCheck) return;
    _checkedThisSession = true;

    try {
      if (!forceCheck) {
        await Future.delayed(const Duration(seconds: 2));
      }
      final uri = Uri.parse('${ApiConfig.baseUrl}/app/version');
      final res = await http
          .get(uri, headers: {'ngrok-skip-browser-warning': 'true'})
          .timeout(const Duration(seconds: 8));

      if (res.statusCode != 200) return;
      final body = jsonDecode(res.body);
      if (body is! Map || body['success'] != true || body['data'] is! Map) {
        return;
      }

      final data = Map<String, dynamic>.from(body['data'] as Map);
      final remoteBuild =
          int.tryParse(data['build_number']?.toString() ?? '') ?? 0;
      if (remoteBuild <= currentBuildNumber) {
        if (showUpToDateToast) {
          Get.snackbar(
            'Đã là phiên bản mới nhất',
            'Bạn đang sử dụng $versionLabel',
            snackPosition: SnackPosition.BOTTOM,
            backgroundColor: const Color(0xFFDCFCE7),
            colorText: const Color(0xFF166534),
          );
        }
        return;
      }

      final remoteVersion = data['version']?.toString() ?? '$remoteBuild';
      final releaseNotes =
          data['release_notes']?.toString() ?? 'Đã có phiên bản mới.';
      final forceUpdate = data['force_update'] == true;
      final apkUrl = data['apk_url']?.toString() ?? '';
      if (apkUrl.isEmpty) return;

      final ctx = Get.overlayContext ?? Get.context;
      if (ctx == null || !ctx.mounted) return;

      bool downloading = false;
      double progress = 0;
      String statusText = '';
      String? errorText;

      await showDialog<void>(
        context: ctx,
        barrierDismissible: !forceUpdate,
        builder: (dlgCtx) => StatefulBuilder(
          builder: (dlgCtx, setDlgState) => PopScope(
            canPop: !forceUpdate && !downloading,
            child: AlertDialog(
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(18),
              ),
              title: Row(
                children: [
                  const Icon(
                    Icons.system_update_rounded,
                    color: Color(0xFF0A4D7C),
                    size: 26,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Có bản cập nhật v$remoteVersion',
                      style: const TextStyle(
                        fontSize: 16.5,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ),
                ],
              ),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 8,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF1F5F9),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Phiên bản hiện tại: v$currentVersion (build $currentBuildNumber)',
                          style: const TextStyle(
                            fontSize: 12,
                            color: Color(0xFF475569),
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          'Phiên bản mới nhất: v$remoteVersion (build $remoteBuild)',
                          style: const TextStyle(
                            fontSize: 12.5,
                            color: Color(0xFF0A4D7C),
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 10),
                  Text(
                    releaseNotes,
                    style: const TextStyle(fontSize: 13.5, height: 1.45),
                  ),
                  if (downloading) ...[
                    const SizedBox(height: 16),
                    LinearProgressIndicator(
                      value: progress > 0 ? progress : null,
                      minHeight: 7,
                      borderRadius: BorderRadius.circular(6),
                      color: const Color(0xFF0A4D7C),
                      backgroundColor: const Color(0xFFE2E8F0),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      statusText.isEmpty
                          ? 'Đang kết nối tải bản cập nhật...'
                          : statusText,
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: Color(0xFF0A4D7C),
                      ),
                    ),
                  ],
                  if (errorText != null) ...[
                    const SizedBox(height: 12),
                    Text(
                      errorText!,
                      style: const TextStyle(
                        fontSize: 12,
                        color: Color(0xFFDC2626),
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                ],
              ),
              actions: [
                if (!forceUpdate && !downloading)
                  TextButton(
                    onPressed: () => Navigator.pop(dlgCtx),
                    child: const Text('Để sau'),
                  ),
                FilledButton.icon(
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF0A4D7C),
                  ),
                  onPressed: downloading
                      ? null
                      : () async {
                          setDlgState(() {
                            downloading = true;
                            progress = 0;
                            errorText = null;
                            statusText = 'Đang chuẩn bị tải...';
                          });
                          try {
                            final tempDir = await getTemporaryDirectory();
                            final savePath =
                                '${tempDir.path}/BenhVienMediCore_v$remoteBuild.apk';
                            final dio = Dio();
                            await dio.download(
                              apkUrl,
                              savePath,
                              options: Options(
                                headers: {'ngrok-skip-browser-warning': 'true'},
                                receiveTimeout: const Duration(minutes: 5),
                              ),
                              onReceiveProgress: (received, total) {
                                if (!dlgCtx.mounted) return;
                                setDlgState(() {
                                  if (total > 0) {
                                    progress = received / total;
                                    final pct =
                                        (progress * 100).toStringAsFixed(0);
                                    final recMb = (received / 1048576)
                                        .toStringAsFixed(1);
                                    final totMb =
                                        (total / 1048576).toStringAsFixed(1);
                                    statusText =
                                        'Đang tải... $pct% ($recMb / $totMb MB)';
                                  } else {
                                    final recMb = (received / 1048576)
                                        .toStringAsFixed(1);
                                    statusText = 'Đang tải... $recMb MB';
                                  }
                                });
                              },
                            );

                            if (!dlgCtx.mounted) return;
                            setDlgState(() {
                              progress = 1;
                              statusText = 'Đang mở trình cài đặt...';
                            });

                            final openRes = await OpenFilex.open(
                              savePath,
                              type:
                                  'application/vnd.android.package-archive',
                            );
                            if (openRes.type != ResultType.done) {
                              // Fallback mở trình duyệt nếu thiết bị chặn mở file nội bộ
                              await launchUrl(
                                Uri.parse(apkUrl),
                                mode: LaunchMode.externalApplication,
                              );
                            }
                            if (dlgCtx.mounted) {
                              setDlgState(() => downloading = false);
                            }
                          } catch (e) {
                            if (!dlgCtx.mounted) return;
                            setDlgState(() {
                              downloading = false;
                              errorText =
                                  'Không tải được trực tiếp (${e.toString()}). Bấm thử lại hoặc tải qua trình duyệt.';
                            });
                          }
                        },
                  icon: Icon(
                    downloading ? Icons.hourglass_top_rounded : Icons.download_rounded,
                    size: 18,
                  ),
                  label: Text(
                    downloading ? 'Đang tải...' : 'Cập nhật ngay',
                  ),
                ),
              ],
            ),
          ),
        ),
      );
    } catch (_) {
      // Im lặng nếu mất mạng hoặc server chưa bật
    }
  }
}
