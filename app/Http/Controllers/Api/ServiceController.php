<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    /**
     * عرض جميع الخدمات الرئيسية
     * GET /api/services/categories
     */
    public function categories()
    {
        $categories = Service::where('type', 'main')->get(['id', 'name_ar', 'name_en']);
        return response()->json($categories);
    }

    /**
     * عرض الخدمات الفرعية تحت فئة رئيسية محددة
     * GET /api/services/categories/{id}/subcategories
     */
    public function subcategories($categoryId)
    {
        $subs = Service::where('type', 'sub')
                       ->where('parent_id', $categoryId)
                       ->get(['id', 'name_ar', 'name_en']);
        return response()->json($subs);
    }

    /**
     * عرض خدمات الصيانة تحت فئة فرعية محددة (مع السعر)
     * GET /api/services/subcategories/{id}/maintenance
     */
    public function maintenance($subcategoryId)
    {
        $services = Service::where('type', 'maintenance')
                           ->where('parent_id', $subcategoryId)
                           ->get(['id', 'name_ar', 'name_en', 'price']);
        return response()->json($services);
    }



    /**
 * عرض شجرة الخدمات كاملة (رئيسي -> فرعي -> صيانة مع السعر)
 * GET /api/services/tree
 */
 public function tree()
 {
    // جلب كل الفئات الرئيسية مع أبنائها (الفئات الفرعية) وأبناء الفئات الفرعية (خدمات الصيانة)
    $categories = Service::where('type', 'main')
        ->with([
            'children' => function ($q) {
                $q->where('type', 'sub')
                  ->with(['children' => function ($q) {
                      $q->where('type', 'maintenance')
                        ->select('id', 'parent_id', 'name_ar', 'name_en', 'price');
                  }])
                  ->select('id', 'parent_id', 'name_ar', 'name_en');
            }
        ])
        ->get(['id', 'name_ar', 'name_en']);

    return response()->json($categories);
 }
}