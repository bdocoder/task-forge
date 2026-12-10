import { createInertiaApp } from "@inertiajs/react";
import { MantineProvider } from "@mantine/core";
import { Notifications } from "@mantine/notifications";
import AppLayout from "@/layouts/app-layout";
import BaseLayout from "@/layouts/base-layout";
import { theme } from "./theme";

await createInertiaApp({
	pages: { path: "./pages", extension: ".tsx" },
	layout: (name) => (name === "home" ? BaseLayout : AppLayout),
	withApp(app) {
		return (
			<MantineProvider theme={theme}>
				<Notifications />
				{app}
			</MantineProvider>
		);
	},
});
