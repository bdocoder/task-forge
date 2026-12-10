import ticketRoutes from "@/wayfinder/routes/ticket";

export type NotificationRecord = {
	id: string;
	type: string;
	data: Record<string, unknown>;
	read_at: string | null;
	created_at: string;
};

export type NotificationResponse = {
	notifications: NotificationRecord[];
	next_cursor: string | null;
};

type NotificationContent = {
	title: string;
	message: string;
};

const ticketNotificationTypes = new Set([
	"App\\Notifications\\TicketAssignedNotification",
	"App\\Notifications\\TicketEditedNotification",
]);
const memberRemovedNotificationType =
	"App\\Notifications\\MemberRemovedNotification";

export function getTicketUrl(notification: NotificationRecord): string | null {
	if (!ticketNotificationTypes.has(notification.type)) {
		return null;
	}

	const projectId = notification.data.project_id;
	const ticketId = notification.data.ticket_id;

	if (typeof projectId !== "number" || typeof ticketId !== "number") {
		return null;
	}

	return ticketRoutes.show({ project: projectId, ticket: ticketId }).url;
}

export function getNotificationContent(
	notification: NotificationRecord,
): NotificationContent {
	if (notification.type === memberRemovedNotificationType) {
		return {
			title:
				typeof notification.data.title === "string"
					? notification.data.title
					: "Project membership update",
			message:
				typeof notification.data.message === "string"
					? notification.data.message
					: "You were removed from a project.",
		};
	}

	if (!ticketNotificationTypes.has(notification.type)) {
		return {
			title: "Notification",
			message: "You have a new notification.",
		};
	}

	return {
		title:
			typeof notification.data.title === "string"
				? notification.data.title
				: "Ticket update",
		message:
			typeof notification.data.message === "string"
				? notification.data.message
				: "A ticket has been updated.",
	};
}
