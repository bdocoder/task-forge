import { router, useHttp } from "@inertiajs/react";
import {
	ActionIcon,
	Button,
	Divider,
	Group,
	Indicator,
	Loader,
	Popover,
	ScrollArea,
	Stack,
	Text,
} from "@mantine/core";
import { notifications } from "@mantine/notifications";
import { BellIcon } from "@phosphor-icons/react";
import { useCallback, useEffect, useState } from "react";
import notificationRoutes from "@/wayfinder/routes/notifications";
import NotificationItem from "./notification-item";
import {
	getTicketUrl,
	type NotificationRecord,
	type NotificationResponse,
} from "./notification-utils";

type NotificationFilter = "all" | "unread";

export default function NotificationPopover({
	unreadCount,
}: {
	unreadCount: number;
}) {
	const [opened, setOpened] = useState(false);
	const [filter, setFilter] = useState<NotificationFilter>("all");
	const [notificationRecords, setNotificationRecords] = useState<
		NotificationRecord[]
	>([]);
	const [nextCursor, setNextCursor] = useState<string | null>(null);
	const [hasNotifications, setHasNotifications] = useState(false);
	const [loadFailed, setLoadFailed] = useState(false);
	const [actionPending, setActionPending] = useState(false);
	const notificationsRequest = useHttp<
		Record<string, never>,
		NotificationResponse
	>({});
	const { get, processing } = notificationsRequest;

	const loadNotifications = useCallback(
		(
			requestedFilter: NotificationFilter,
			cursor: string | null = null,
			append = false,
		) => {
			setLoadFailed(false);
			const query = new URLSearchParams({ filter: requestedFilter });
			if (cursor !== null) {
				query.set("cursor", cursor);
			}

			void get(`${notificationRoutes.index().url}?${query.toString()}`, {
				onSuccess: (response) => {
					setNotificationRecords((currentNotifications) =>
						append
							? [...currentNotifications, ...response.notifications]
							: response.notifications,
					);
					setNextCursor(response.next_cursor);
					if (requestedFilter === "all") {
						setHasNotifications(
							response.notifications.length > 0 ||
								response.next_cursor !== null,
						);
					}
				},
				onHttpException: (error) => {
					setLoadFailed(true);
					notifications.show({
						message: `Could not load notifications (${error.status}).`,
						color: "red",
					});
				},
				onNetworkError: (error) => {
					setLoadFailed(true);
					notifications.show({
						message: `Could not load notifications: ${error.message}`,
						color: "red",
					});
				},
			});
		},
		[get],
	);

	useEffect(() => {
		if (opened) {
			loadNotifications(filter);
		}
	}, [filter, loadNotifications, opened]);

	const markAllAsRead = () => {
		if (actionPending || unreadCount === 0) {
			return;
		}

		router.post(
			notificationRoutes["read-all"]().url,
			{},
			{
				onStart: () => setActionPending(true),
				onSuccess: () => loadNotifications(filter),
				onFinish: () => setActionPending(false),
			},
		);
	};

	const deleteNotification = (id: string) => {
		if (actionPending) {
			return;
		}

		router.delete(notificationRoutes.destroy(id).url, {
			onStart: () => setActionPending(true),
			onSuccess: () => loadNotifications(filter),
			onFinish: () => setActionPending(false),
		});
	};

	const deleteAllNotifications = () => {
		if (actionPending || !hasNotifications) {
			return;
		}

		router.delete(notificationRoutes["destroy-all"]().url, {
			onStart: () => setActionPending(true),
			onSuccess: () => {
				setHasNotifications(false);
				loadNotifications(filter);
			},
			onFinish: () => setActionPending(false),
		});
	};

	const openNotification = (notification: NotificationRecord) => {
		const targetUrl = getTicketUrl(notification);

		if (actionPending || targetUrl === null) {
			return;
		}

		router.post(
			notificationRoutes.read(notification.id).url,
			{},
			{
				preserveScroll: true,
				onStart: () => setActionPending(true),
				onSuccess: () => {
					loadNotifications(filter);
					router.visit(targetUrl);
				},
				onFinish: () => setActionPending(false),
			},
		);
	};

	const changeFilter = (nextFilter: NotificationFilter) => {
		if (filter === nextFilter) {
			return;
		}

		setNotificationRecords([]);
		setNextCursor(null);
		setFilter(nextFilter);
	};

	return (
		<Popover
			opened={opened}
			onChange={setOpened}
			position="bottom-end"
			shadow="md"
			withArrow
			width={420}
		>
			<Popover.Target>
				<Indicator
					disabled={unreadCount === 0}
					label={unreadCount > 99 ? "99+" : unreadCount}
					size={18}
				>
					<ActionIcon
						variant="transparent"
						aria-label="Notifications"
						data-test="notifications-toggle"
						onClick={() => setOpened((isOpened) => !isOpened)}
					>
						<BellIcon />
					</ActionIcon>
				</Indicator>
			</Popover.Target>
			<Popover.Dropdown>
				<Stack gap="sm">
					<Group justify="space-between">
						<Text fw={600}>Notifications</Text>
						<Group gap="xs">
							<Button
								size="xs"
								variant={filter === "all" ? "light" : "subtle"}
								data-test="notification-filter-all"
								disabled={processing}
								onClick={() => changeFilter("all")}
							>
								All
							</Button>
							<Button
								size="xs"
								variant={filter === "unread" ? "light" : "subtle"}
								data-test="notification-filter-unread"
								disabled={processing}
								onClick={() => changeFilter("unread")}
							>
								Unread
							</Button>
						</Group>
					</Group>

					<Group justify="space-between">
						<Button
							size="xs"
							variant="subtle"
							disabled={actionPending || unreadCount === 0}
							data-test="mark-all-notifications-read"
							onClick={markAllAsRead}
						>
							Mark all as read
						</Button>
						<Button
							size="xs"
							color="red"
							variant="subtle"
							disabled={actionPending || !hasNotifications}
							data-test="delete-all-notifications"
							onClick={deleteAllNotifications}
						>
							Delete all
						</Button>
					</Group>

					<Divider />

					{processing ? (
						<Group justify="center" py="md">
							<Loader size="sm" />
						</Group>
					) : loadFailed ? (
						<Button variant="subtle" onClick={() => loadNotifications(filter)}>
							Retry loading notifications
						</Button>
					) : notificationRecords.length === 0 ? (
						<Text c="dimmed" size="sm" ta="center" py="md">
							{filter === "unread"
								? "No unread notifications."
								: "No notifications."}
						</Text>
					) : (
						<ScrollArea h={320} offsetScrollbars>
							<Stack gap="xs">
								{notificationRecords.map((notification) => (
									<NotificationItem
										key={notification.id}
										notification={notification}
										actionPending={actionPending}
										canOpen={getTicketUrl(notification) !== null}
										onOpen={openNotification}
										onDelete={deleteNotification}
									/>
								))}
							</Stack>
						</ScrollArea>
					)}
					{nextCursor !== null && !loadFailed && (
						<Button
							variant="subtle"
							disabled={processing}
							data-test="load-more-notifications"
							onClick={() => loadNotifications(filter, nextCursor, true)}
						>
							Load more
						</Button>
					)}
				</Stack>
			</Popover.Dropdown>
		</Popover>
	);
}
