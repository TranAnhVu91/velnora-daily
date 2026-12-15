<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

/**
 * Email đặt lại mật khẩu: link trỏ về storefront hash route
 * {APP_URL}/#/reset-password?token=...&email=...
 * Token chỉ nằm trong email (mailer thật) — không trả qua API, không log.
 * Dev: MAIL_MAILER=log ghi email vào storage/logs (chỉ dùng local).
 */
class ResetPasswordNotification extends Notification
{
    public function __construct(#[SensitiveParameter] public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $expire = (int) config('auth.passwords.users.expire', 60);
        $url = rtrim((string) config('app.url'), '/')
            .'/#/reset-password?token='.urlencode($this->token)
            .'&email='.urlencode($notifiable->getEmailForPasswordReset());

        return (new MailMessage)
            ->subject('Đặt lại mật khẩu VELNORA DAILY')
            ->greeting('Xin chào '.($notifiable->name ?? 'bạn').',')
            ->line('Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản VELNORA DAILY của bạn.')
            ->action('Đặt lại mật khẩu', $url)
            ->line("Liên kết này hết hạn sau {$expire} phút và chỉ dùng được một lần.")
            ->line('Nếu bạn không yêu cầu đặt lại mật khẩu, vui lòng bỏ qua email này — mật khẩu hiện tại không thay đổi.');
    }
}
