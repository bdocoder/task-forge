import { Link } from "@inertiajs/react";
import {
	ActionIcon,
	Group,
	Stack,
	Text,
	Title,
	UnstyledButton,
} from "@mantine/core";
import { DotsThreeVerticalIcon } from "@phosphor-icons/react";
import type { ReactNode } from "react";
import ProjectOptionsMenu from "@/components/project-options-menu";
import projectRoutes from "@/wayfinder/routes/project";
import ticketRoutes from "@/wayfinder/routes/ticket";
import type { App } from "@/wayfinder/types";

export default function ProjectPage({
	project,
	activeTab,
	children,
}: {
	project: App.Models.Project;
	activeTab: "statistics" | "tickets";
	children: ReactNode;
}) {
	const tabs = [
		{
			value: "statistics",
			label: "Statistics",
			href: projectRoutes.show(project.id).url,
		},
		{
			value: "tickets",
			label: "Tickets",
			href: ticketRoutes.index(project.id).url,
		},
	];

	return (
		<Stack gap="lg">
			<Stack gap="xs">
				<Group justify="space-between" align="flex-start" wrap="nowrap">
					<Title className="min-w-0 wrap-anywhere">{project.title}</Title>
					<ProjectOptionsMenu project={project}>
						<ActionIcon
							className="shrink-0"
							variant="default"
							aria-label="Project options"
							data-test="project-options"
						>
							<DotsThreeVerticalIcon />
						</ActionIcon>
					</ProjectOptionsMenu>
				</Group>
				{project.description && (
					<Text c="dimmed" className="whitespace-pre-wrap wrap-anywhere">
						{project.description}
					</Text>
				)}
			</Stack>
			<Group
				component="nav"
				aria-label="Project sections"
				gap="xs"
				className="border-b border-default-border"
			>
				{tabs.map(({ value, label, href }) => (
					<UnstyledButton
						key={value}
						component={Link}
						href={href}
						aria-current={activeTab === value ? "page" : undefined}
						className="border-b-2 border-transparent px-4 py-2 text-sm font-medium hover:bg-[var(--mantine-color-default-hover)] aria-[current=page]:border-current"
					>
						{label}
					</UnstyledButton>
				))}
			</Group>
			{children}
		</Stack>
	);
}
