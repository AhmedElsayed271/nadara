<template>
    <svg
        :class="typeof size === 'string' ? size : ''"
        :style="typeof size === 'number' ? { width: size + 'px', height: size + 'px' } : {}"
        viewBox="0 0 24 24"
        :fill="filled ? 'currentColor' : 'none'"
        :stroke="filled ? 'none' : 'currentColor'"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <path v-for="(path, index) in paths" :key="index" :d="path" />
    </svg>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    name: { type: String, required: true },
    size: { type: [String, Number], default: 20 },
    filled: { type: Boolean, default: false },
});

const map = {
    search: ['M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z'],
    bag: ['M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z'],
    cart: ['M3 3h2l2.4 12.2a2 2 0 002 1.8h7.7a2 2 0 002-1.6L21 8H6', 'M9 21a1 1 0 100-2 1 1 0 000 2z', 'M18 21a1 1 0 100-2 1 1 0 000 2z'],
    user: ['M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2', 'M12 11a4 4 0 100-8 4 4 0 000 8z'],
    menu: ['M4 6h16M4 12h16M4 18h16'],
    x: ['M6 18L18 6M6 6l12 12'],
    heart: ['M20.8 4.6a5.5 5.5 0 00-7.8 0L12 5.6l-1-1a5.5 5.5 0 10-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 000-7.8z'],
    star: ['M12 2.5l2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.4l-5.8 3 1.1-6.5L2.6 9.3l6.5-.9z'],
    'chevron-down': ['M6 9l6 6 6-6'],
    'chevron-left': ['M15 18l-6-6 6-6'],
    'chevron-right': ['M9 6l6 6-6 6'],
    'arrow-left': ['M19 12H5M11 18l-6-6 6-6'],
    'arrow-right': ['M5 12h14M13 6l6 6-6 6'],
    truck: ['M1 3h15v13H1zM16 8h4l3 3v5h-7V8z', 'M5.5 21a2 2 0 100-4 2 2 0 000 4z', 'M18.5 21a2 2 0 100-4 2 2 0 000 4z'],
    shield: ['M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z'],
    headset: ['M3 18v-6a9 9 0 0118 0v6', 'M21 19a2 2 0 01-2 2h-1a2 2 0 01-2-2v-3a2 2 0 012-2h3v5z', 'M3 19a2 2 0 002 2h1a2 2 0 002-2v-3a2 2 0 00-2-2H3v5z'],
    refresh: ['M23 4v6h-6M1 20v-6h6', 'M3.5 9a9 9 0 0114.9-3.4L23 10M1 14l4.6 4.4A9 9 0 0020.5 15'],
    plus: ['M12 5v14M5 12h14'],
    minus: ['M5 12h14'],
    trash: ['M3 6h18M8 6V4a1 1 0 011-1h6a1 1 0 011 1v2M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6', 'M10 11v6M14 11v6'],
    check: ['M20 6L9 17l-5-5'],
    'check-circle': ['M22 11.1V12a10 10 0 11-5.9-9.1M22 4L12 14l-3-3'],
    'alert-circle': ['M12 8v4M12 16h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    package: ['M16.5 9.4L7.5 4.2M21 16V8a2 2 0 00-1-1.7l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.7l7 4a2 2 0 002 0l7-4A2 2 0 0021 16zM3.3 7l8.7 5 8.7-5M12 22V12'],
    'credit-card': ['M1 4h22v16H1zM1 10h22'],
    'map-pin': ['M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z', 'M12 13a3 3 0 100-6 3 3 0 000 6z'],
    phone: ['M22 16.9v3a2 2 0 01-2.2 2 19.8 19.8 0 01-8.6-3.1 19.5 19.5 0 01-6-6A19.8 19.8 0 012.1 4.2 2 2 0 014.1 2h3a2 2 0 012 1.7c.1 1 .4 1.9.7 2.8a2 2 0 01-.5 2.1L8.1 9.9a16 16 0 006 6l1.3-1.2a2 2 0 012.1-.5c.9.3 1.8.6 2.8.7a2 2 0 011.7 2z'],
    mail: ['M4 4h16a2 2 0 012 2v12a2 2 0 01-2 2H4a2 2 0 01-2-2V6a2 2 0 012-2zM22 6l-10 7L2 6'],
    home: ['M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2zM9 22V12h6v10'],
    logout: ['M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9'],
    sparkles: ['M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9zM19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z'],
    filter: ['M4 6h16M7 12h10M10 18h4'],
    gift: ['M20 12v10H4V12M2 7h20v5H2zM12 22V7M12 7H8a2.5 2.5 0 010-5c2 0 4 5 4 5zM12 7h4a2.5 2.5 0 000-5c-2 0-4 5-4 5z'],
    clock: ['M12 22a10 10 0 100-20 10 10 0 000 20zM12 6v6l4 2'],
    eye: ['M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z', 'M12 15a3 3 0 100-6 3 3 0 000 6z'],
    external: ['M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6M15 3h6v6M10 14L21 3'],
    lock: ['M5 11h14v10H5zM8 11V7a4 4 0 018 0v4'],
    loader: ['M12 2v4M12 18v4M4.9 4.9l2.8 2.8M16.3 16.3l2.8 2.8M2 12h4M18 12h4M4.9 19.1l2.8-2.8M16.3 7.7l2.8-2.8'],
    sliders: ['M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6'],
};

const paths = computed(() => map[props.name] || map.package);
</script>
