<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Http\Requests\ImageUploadRequest;
use App\Models\Setting;
use App\Services\ImageService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;

class SettingsController extends Controller
{
    public function __construct(private ImageService $images) {}

    public function index(): JsonResponse
    {
        $map = Setting::allMap(true);
        $out = [];
        foreach ($map as $key => $value) {
            $out[$key] = $value;
        }
        $out['paymob_configured'] = filled(config('services.paymob.api_key'))
            && filled(config('services.paymob.hmac_secret'))
            && filled(config('services.paymob.integration_id'));
        return response()->json($out);
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $settings = $request->validated()['settings'];
        $allowed = [
            'store_name', 'store_name_en', 'phone', 'whatsapp', 'address', 'address_en', 'currency',
            'free_shipping_threshold', 'minimum_order_value', 'assembly_fee_default',
            'facebook_url', 'instagram_url', 'tiktok_url', 'delivery_note', 'paymob_enabled', 'low_stock_threshold',
        ];
        $save = [];
        foreach ($allowed as $key) {
            if (! array_key_exists($key, $settings)) {
                continue;
            }
            $value = $settings[$key];
            if ($key === 'low_stock_threshold') $value = (string) max(0, min(100000, (int) $value));
            if (in_array($key, ['free_shipping_threshold', 'minimum_order_value', 'assembly_fee_default'], true)) {
                $value = Money::decimal($value ?? 0);
            }
            if ($key === 'paymob_enabled') {
                $value = ($value === true || $value === '1' || $value === 1 || $value === 'true' || $value === 'on') ? '1' : '0';
            }
            $save[$key] = $value === null ? null : (string) $value;
        }
        Setting::setMany($save);
        return response()->json(['message' => 'تم حفظ الإعدادات.', 'settings' => Setting::allMap(true)]);
    }

    public function uploadLogo(ImageUploadRequest $request): JsonResponse
    {
        $old = Setting::get('logo_url');
        if ($old) {
            $this->images->delete($old);
        }
        $path = $this->images->store($request->file('image'), 'settings');
        Setting::set('logo_url', $path);
        return response()->json(['logo_url' => $path, 'image' => $path, 'image_thumb' => $this->images->thumbPath($path)]);
    }

    public function uploadHero(ImageUploadRequest $request): JsonResponse
    {
        $type = $request->input('type', 'desktop') === 'mobile' ? 'hero_mobile_image' : 'hero_image';
        $old = Setting::get($type);
        if ($old) {
            $this->images->delete($old);
        }
        $path = $this->images->store($request->file('image'), 'settings');
        Setting::set($type, $path);
        return response()->json([$type => $path, 'image' => $path, 'image_thumb' => $this->images->thumbPath($path)]);
    }
}
