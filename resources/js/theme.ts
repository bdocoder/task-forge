import { createTheme } from "@mantine/core";

export const theme = createTheme({
	primaryColor: "indigo",
	activeClassName: "transition-transform active:scale-95",
	components: {
		Modal: {
			defaultProps: {
				centered: true,
			},
		},
	},
});
