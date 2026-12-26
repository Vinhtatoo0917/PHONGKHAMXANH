<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Mã OTP Đăng Ký Tài Khoản</title>
</head>
<body style="margin:0;padding:0;background:#f3f6fa;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <div style="max-width:520px;margin:28px auto;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
        <div style="background:linear-gradient(135deg,#072e54,#0e7c94);padding:22px 24px;color:#ffffff;">
            <div style="font-size:18px;font-weight:800;letter-spacing:0.2px;">Bệnh viện MediCore</div>
            <div style="font-size:13px;opacity:0.9;margin-top:4px;">Xác thực đăng ký tài khoản bệnh nhân</div>
        </div>
        <div style="padding:24px;">
            <p style="margin:0 0 12px;font-size:14px;line-height:1.6;">Xin chào,</p>
            <p style="margin:0 0 18px;font-size:14px;line-height:1.6;">
                Mã xác thực OTP để hoàn tất đăng ký tài khoản trên ứng dụng <strong>MediCore</strong> của bạn là:
            </p>
            <div style="text-align:center;background:#eff6ff;border:1px dashed #0f4c81;border-radius:12px;padding:16px;margin:0 0 18px;">
                <span style="font-size:32px;font-weight:800;letter-spacing:8px;color:#0f4c81;">{{ $otpCode }}</span>
            </div>
            <p style="margin:0 0 8px;font-size:13px;color:#475569;line-height:1.5;">
                Mã có hiệu lực trong <strong>5 phút</strong>. Vui lòng không chia sẻ mã này cho bất kỳ ai.
            </p>
            <p style="margin:0;font-size:12px;color:#94a3b8;">
                Nếu bạn không yêu cầu đăng ký tài khoản, vui lòng bỏ qua email này.
            </p>
        </div>
    </div>
</body>
</html>
