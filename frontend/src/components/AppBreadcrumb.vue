<script setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import router from '@/router'

const { locale } = useI18n()
const rawBreadcrumbs = ref([])

const routeLabels = {
  Home: { ar: 'الرئيسية', en: 'Home' },
  Dashboard: { ar: 'لوحة التحكم', en: 'Dashboard' },
  Products: { ar: 'المنتجات', en: 'Products' },
  ProductDetail: { ar: 'تفاصيل المنتج', en: 'Product Details' },
  MainCategories: { ar: 'الأقسام', en: 'Categories' },
  MainCategoryDetail: { ar: 'القسم', en: 'Category' },
  Cart: { ar: 'عربة التسوق', en: 'Cart' },
  Checkout: { ar: 'إتمام الطلب', en: 'Checkout' },
  Wishlist: { ar: 'المفضلة', en: 'Wishlist' },
  Orders: { ar: 'طلباتي', en: 'My Orders' },
  SavedCards: { ar: 'طرق الدفع', en: 'Payment Methods' },
  Notifications: { ar: 'الإشعارات', en: 'Notifications' },
  Profile: { ar: 'الملف الشخصي', en: 'Profile' },
  Settings: { ar: 'الإعدادات', en: 'Settings' },
  ContactUs: { ar: 'اتصل بنا', en: 'Contact Us' },
  PrivacyPolicy: { ar: 'سياسة الخصوصية', en: 'Privacy Policy' },
  RefundPolicy: { ar: 'سياسة الاسترجاع', en: 'Refund Policy' },
  ShippingPolicy: { ar: 'سياسة الشحن', en: 'Shipping Policy' },
  AdminProducts: { ar: 'إدارة المنتجات', en: 'Manage Products' },
  AdminMainCategories: { ar: 'إدارة الأقسام', en: 'Manage Categories' },
  AdminMaterials: { ar: 'إدارة المواد', en: 'Manage Materials' },
  AdminShippingRates: { ar: 'أسعار الشحن', en: 'Shipping Rates' },
  AdminOrders: { ar: 'إدارة الطلبات', en: 'Manage Orders' },
  AdminCoupons: { ar: 'الكوبونات', en: 'Coupons' },
  AdminHeroImages: { ar: 'صور الهيرو', en: 'Hero Images' },
  AdminUsers: { ar: 'المستخدمون', en: 'Users' },
  AdminApprovals: { ar: 'الموافقات', en: 'Approvals' },
  DomainVerification: { ar: 'التحقق من النطاق', en: 'Domain Verification' },
  Plans: { ar: 'الخطط', en: 'Plans' },
  Tickets: { ar: 'التذاكر', en: 'Tickets' },
  TicketCreate: { ar: 'تذكرة جديدة', en: 'New Ticket' },
  TicketDetail: { ar: 'تفاصيل التذكرة', en: 'Ticket Details' },
  DesignerProducts: { ar: 'منتجاتي', en: 'My Products' },
  DesignerProductCreate: { ar: 'إضافة منتج', en: 'Add Product' },
  TesterProducts: { ar: 'مراجعة المنتجات', en: 'Product Review' },
}

const getBreadcrumbs = () => {
  return router.currentRoute.value.matched
    .filter((r) => r.name)
    .map((route) => ({
      active: route.path === router.currentRoute.value.fullPath,
      name: String(route.name),
      path: `${router.options.history.base}${route.path}`,
    }))
}

const breadcrumbs = computed(() =>
  rawBreadcrumbs.value.map((item) => {
    const mapped = routeLabels[item.name]
    const label = mapped
      ? (locale.value === 'ar' ? mapped.ar : mapped.en)
      : item.name.replace(/([a-z])([A-Z])/g, '$1 $2')
    return { ...item, label }
  })
)

router.afterEach(() => {
  rawBreadcrumbs.value = getBreadcrumbs()
})

onMounted(() => {
  rawBreadcrumbs.value = getBreadcrumbs()
})
</script>

<template>
  <CBreadcrumb class="my-0">
    <CBreadcrumbItem
      v-for="item in breadcrumbs"
      :key="item.path + item.name"
      :href="item.active ? '' : item.path"
      :active="item.active"
    >
      {{ item.label }}
    </CBreadcrumbItem>
  </CBreadcrumb>
</template>
