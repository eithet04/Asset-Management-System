<x-layouts.app :title="$__env->yieldContent('breadcrumb', 'Dashboard')" section="IT operations">
    <div class="ui-page">
        @yield('content')
    </div>
</x-layouts.app>
