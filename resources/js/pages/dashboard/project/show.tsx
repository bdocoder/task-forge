import { usePage } from "@inertiajs/react";
import { Paper, SimpleGrid, Stack, Text } from "@mantine/core";
import ProjectPage from "@/components/project/project-page";
import type { App } from "@/wayfinder/types";

export default function ProjectShow() {
	const {
		props: { project, statistics },
	} = usePage<{
		project: App.Models.Project;
		statistics: {
			total: number;
			completed: number;
			closed_this_month: number;
			closed_this_week: number;
		};
	}>();

	const cards = [
		{
			label: "Closed tickets",
			value: `${statistics.completed} of ${statistics.total}`,
		},
		{ label: "Closed this month", value: statistics.closed_this_month },
		{ label: "Closed this week", value: statistics.closed_this_week },
	];

	return (
		<ProjectPage project={project} activeTab="statistics">
			<SimpleGrid cols={{ base: 1, sm: 3 }}>
				{cards.map(({ label, value }) => (
					<Paper key={label} withBorder p="md" radius="md">
						<Stack gap="xs">
							<Text size="sm" c="dimmed">
								{label}
							</Text>
							<Text size="xl" fw={700}>
								{value}
							</Text>
						</Stack>
					</Paper>
				))}
			</SimpleGrid>
		</ProjectPage>
	);
}
