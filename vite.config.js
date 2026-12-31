import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import tailwindcss from "@tailwindcss/vite";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "resources/css/app.css",
                "resources/css/filament-components.css",
                "resources/css/filament/admin/theme.css",
                "resources/js/app.js",
                "resources/js/portfolio-analytics-charts.js",
                "resources/js/filament-admin-chart-labels.js",
                "resources/js/passkeys.js",
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        cors: true,
        watch: {
            ignored: ["**/storage/framework/views/**"],
        },
    },
    build: {
        rolldownOptions: {
            output: {
                codeSplitting: {
                    groups: [
                        {
                            name: "vendor-livewire",
                            test: /[\\/]vendor[\\/]livewire[\\/]livewire[\\/]/,
                        },
                        {
                            name: "vendor-gsap",
                            test: /[\\/]node_modules[\\/]gsap[\\/]/,
                        },
                    ],
                },
            },
        },
    },
});
