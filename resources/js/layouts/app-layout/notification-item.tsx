import { ActionIcon, Group, Stack, Text, UnstyledButton } from "@mantine/core";
import { TrashIcon } from "@phosphor-icons/react";
import {
	getNotificationContent,
	type NotificationRecord,
} from "./notification-utils";

type NotificationItemProps = {
	notification: NotificationRecord;
	actionPending: boolean;
	canOpen: boolean;
	onOpen: (notification: NotificationRecord) => void;
	onDelete: (id: string) => void;
};

export default function NotificationItem({
	notification,
	actionPending,
	canOpen,
	onOpen,
	onDelete,
}: NotificationItemProps) {
	const content = getNotificationContent(notification);

	return (
		<Group align="start" gap="xs" wrap="nowrap">
			<UnstyledButton
				data-test={`notification-${notification.id}`}
				disabled={!canOpen || actionPending}
				onClick={() => onOpen(notification)}
				style={{
					flex: 1,
					padding: "var(--mantine-spacing-xs)",
					textAlign: "left",
					cursor: canOpen && !actionPending ? "pointer" : "default",
				}}
			>
				<Stack gap={2}>
					<Text fw={notification.read_at === null ? 600 : 400} size="sm">
						{content.title}
					</Text>
					<Text c="dimmed" size="xs">
						{content.message}
					</Text>
					<Text c="dimmed" size="xs">
						{new Date(notification.created_at).toLocaleString()}
					</Text>
				</Stack>
			</UnstyledButton>
			<ActionIcon
				variant="subtle"
				color="red"
				aria-label="Delete notification"
				data-test={`delete-notification-${notification.id}`}
				disabled={actionPending}
				onClick={() => onDelete(notification.id)}
			>
				<TrashIcon />
			</ActionIcon>
		</Group>
	);
}
