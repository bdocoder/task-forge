import type { PropsWithChildren } from "react";
import useNotificationListener from "@/lib/hooks/use-notification-listener";

export default function BaseLayout({ children }: PropsWithChildren) {
	useNotificationListener();

	return children;
}
