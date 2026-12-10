import { usePage } from "@inertiajs/react";
import { notifications } from "@mantine/notifications";
import { useEffect } from "react";

export default function useNotificationListener() {
	const {
		props: { flash },
	} = usePage();

	useEffect(() => {
		if (flash.success)
			notifications.show({
				message: flash.success.toString(),
				color: "green",
			});
		if (flash.error)
			notifications.show({
				message: flash.error.toString(),
				color: "red",
			});
	}, [flash]);
}
