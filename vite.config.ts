import inertia from "@inertiajs/vite";
import { wayfinder } from "@laravel/vite-plugin-wayfinder";
import tailwindcss from "@tailwindcss/vite";
import laravel from "laravel-vite-plugin";
import { bunny } from "laravel-vite-plugin/fonts";
import { defineConfig } from "vite";

export default defineConfig({
	plugins: [
		laravel({
			input: ["resources/js/app.tsx", "resources/css/app.css"],
			refresh: true,
			fonts: [
				bunny("Instrument Sans", {
					weights: [400, 500, 600],
				}),
			],
		}),
		wayfinder(),
		tailwindcss(),
		inertia(),
	],
	server: {
		watch: {
			ignored: ["**/storage/framework/views/**"],
		},
	},
	resolve: {
		tsconfigPaths: true,
	},
});
