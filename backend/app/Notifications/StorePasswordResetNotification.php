<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StorePasswordResetNotification extends Notification
{
    use Queueable;

    public function __construct(private string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $base = rtrim((string) config('app.frontend_url', config('app.url')), '/');
        $url = $base.'/reset-password?'.http_build_query([
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject('TOWN TECH password reset / استعادة كلمة مرور تاون تك')
            ->line('We received a request to reset your TOWN TECH password. / وصلنا طلب لاستعادة كلمة مرور حسابك في تاون تك.')
            ->action('Set a new password / اختار كلمة مرور جديدة', $url)
            ->line('This link expires in 60 minutes and can be used once. / الرابط صالح لمدة ساعة وبيستخدم مرة واحدة.')
            ->line('If you did not request this, you can ignore this email. / لو ما طلبتش الاستعادة، تجاهل الرسالة دي.');
    }
}
