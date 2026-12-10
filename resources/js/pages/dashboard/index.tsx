import { Head, Link, usePage } from "@inertiajs/react";
import {
	Badge,
	Button,
	Group,
	Paper,
	SimpleGrid,
	Stack,
	Text,
	Title,
} from "@mantine/core";
import {
	ArrowRightIcon,
	CheckCircleIcon,
	ClockIcon,
	TicketIcon,
} from "@phosphor-icons/react";
import TicketStatusBadge from "@/components/project/ticket-status-badge";
import TicketStatus from "@/wayfinder/App/Enums/TicketStatus";
import ticketRoutes from "@/wayfinder/routes/ticket";
import type { App } from "@/wayfinder/types";

type DashboardTicket = Pick<
	App.Models.Ticket,
	"id" | "title" | "status" | "updated_at"
> & {
	page_number: number;
};

type DashboardProject = Pick<App.Models.Project, "id" | "title"> & {
	my_open_tickets_count: number;
	my_in_progress_tickets_count: number;
	tickets: DashboardTicket[];
};

type DashboardProps = {
	attentionProjects: DashboardProject[];
	statistics: {
		projects_needing_attention: number;
		open_tickets: number;
		in_progress_tickets: number;
	};
};

export default function Dashboard({
	attentionProjects,
	statistics,
}: DashboardProps) {
	const {
		props: { user },
	} = usePage<{ user: App.Models.User }>();

	const statCards = [
		{
			label: "Open tickets assigned to you",
			value: statistics.open_tickets,
			description: "Across your projects",
			icon: TicketIcon,
		},
		{
			label: "Projects needing attention",
			value: statistics.projects_needing_attention,
			description: "Projects with open work for you",
			icon: CheckCircleIcon,
		},
		{
			label: "In progress",
			value: statistics.in_progress_tickets,
			description: "Tickets you are actively working on",
			icon: ClockIcon,
		},
	];

	return (
		<>
			<Head title="Dashboard" />

			<Stack gap="xl">
				<Stack gap={4}>
					<Text size="sm" c="dimmed">
						Your workspace
					</Text>
					<Title order={1}>Welcome back, {user.name.split(" ")[0]}</Title>
					<Text c="dimmed">
						Here's what needs your attention across your projects.
					</Text>
				</Stack>

				<SimpleGrid cols={{ base: 1, sm: 2, lg: 3 }}>
					{statCards.map(({ label, value, description, icon: Icon }) => (
						<Paper key={label} withBorder p="lg" radius="md">
							<Group justify="space-between" align="flex-start">
								<Stack gap={4}>
									<Text size="sm" c="dimmed">
										{label}
									</Text>
									<Text size="xl" fw={700}>
										{value}
									</Text>
									<Text size="xs" c="dimmed">
										{description}
									</Text>
								</Stack>
								<Icon size={22} />
							</Group>
						</Paper>
					))}
				</SimpleGrid>

				<Stack gap="md">
					<Group justify="space-between" align="flex-end">
						<Stack gap={4}>
							<Title order={2}>Projects needing attention</Title>
							<Text c="dimmed">
								Open tickets assigned to you, grouped by project.
							</Text>
						</Stack>
						<Text size="sm" c="dimmed">
							{statistics.projects_needing_attention}{" "}
							{statistics.projects_needing_attention === 1
								? "project"
								: "projects"}
						</Text>
					</Group>

					{attentionProjects.length === 0 ? (
						<Paper withBorder p="xl" radius="md">
							<Stack align="center" gap="xs">
								<CheckCircleIcon size={32} />
								<Title order={3}>You're all caught up</Title>
								<Text c="dimmed" ta="center">
									There are no open tickets assigned to you right now. New work
									will show up here.
								</Text>
							</Stack>
						</Paper>
					) : (
						<SimpleGrid cols={{ base: 1, xl: 2 }}>
							{attentionProjects.map((project) => (
								<Paper key={project.id} withBorder p="lg" radius="md">
									<Stack gap="md">
										<Group justify="space-between" align="flex-start">
											<Title order={3}>{project.title}</Title>
											<Badge>
												{project.my_open_tickets_count}{" "}
												{project.my_open_tickets_count === 1
													? "open ticket"
													: "open tickets"}
											</Badge>
										</Group>

										<Stack gap="xs">
											{project.tickets.map((ticket) => (
												<Group
													key={ticket.id}
													justify="space-between"
													wrap="nowrap"
												>
													<Group gap="xs" wrap="nowrap" className="min-w-0">
														<Text
															size="sm"
															fw={500}
															lineClamp={1}
															className="min-w-0 flex-1"
														>
															{ticket.title}
														</Text>
														<Button
															component={Link}
															href={`${ticketRoutes.index(project.id).url}?page=${ticket.page_number}&openTicket=${ticket.id}`}
															size="xs"
															data-test={`view-attention-ticket-${ticket.id}`}
															variant="subtle"
															flex="none"
														>
															View ticket
														</Button>
													</Group>
													<TicketStatusBadge
														status={ticket.status}
														variant="light"
														color={
															ticket.status === TicketStatus.IN_PROGRESS
																? "blue"
																: "gray"
														}
														flex="none"
													/>
												</Group>
											))}
										</Stack>

										<Button
											component={Link}
											href={ticketRoutes.index(project.id).url}
											variant="light"
											rightSection={<ArrowRightIcon size={16} />}
										>
											View project tickets
										</Button>
									</Stack>
								</Paper>
							))}
						</SimpleGrid>
					)}
				</Stack>
			</Stack>
		</>
	);
}
