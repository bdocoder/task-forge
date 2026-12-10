import { Link, usePage } from "@inertiajs/react";
import {
	ActionIcon,
	AppShell,
	Burger,
	Button,
	Container,
	Group,
	NavLink,
	ScrollArea,
	Text,
	Title,
} from "@mantine/core";
import { useDisclosure } from "@mantine/hooks";
import { PlusIcon } from "@phosphor-icons/react";
import { type PropsWithChildren, type ReactNode, useCallback } from "react";
import ProjectDetailsModal from "@/components/project-details-modal";
import ProjectOptionsMenu from "@/components/project-options-menu";
import useNotificationListener from "@/lib/hooks/use-notification-listener";
import routes from "@/wayfinder/routes";
import projectRoutes from "@/wayfinder/routes/project";
import { App } from "@/wayfinder/types";
import NotificationPopover from "./notification-popover";

import Project = App.Models.Project;

export default function AppLayout({ children }: PropsWithChildren) {
	useNotificationListener();

	const page = usePage<{
		user: App.Models.User | null;
		isTemporaryAccount: boolean;
		projects: Project[];
		unreadNotificationsCount: number;
	}>();
	const { user, isTemporaryAccount } = page.props;
	const isAuthenticated = user !== null;
	const needsSettingsAttention =
		user !== null && (isTemporaryAccount || user.email_verified_at === null);

	const [mobileOpened, { toggle: toggleMobile, close: closeMobile }] =
		useDisclosure(false);
	const [
		createProjectModalOpened,
		{ open: openCreateProjectModal, close: closeCreateProjectModal },
	] = useDisclosure(false);

	const SidebarLink = useCallback(
		({
			href,
			label,
			rightSection,
		}: {
			href: string;
			label: string;
			rightSection?: ReactNode;
		}) => (
			<NavLink
				component={Link}
				href={href}
				label={label}
				rightSection={rightSection}
				onClick={closeMobile}
				active={page.url === href}
			/>
		),
		[page.url, closeMobile],
	);

	const headerHeight = 60;
	const navbarBreakpoint = "sm";

	return (
		<>
			<AppShell
				header={{ height: headerHeight }}
				navbar={{
					width: 280,
					breakpoint: navbarBreakpoint,
					collapsed: {
						mobile: !mobileOpened,
						desktop: !isAuthenticated,
					},
				}}
				padding="md"
			>
				<AppShell.Header>
					<Group h="100%" px="md">
						<Group>
							<Burger
								opened={mobileOpened}
								onClick={toggleMobile}
								hiddenFrom={navbarBreakpoint}
								size="sm"
								aria-label="Open sidebar"
							/>
							<Text fw={600}>{import.meta.env.VITE_APP_NAME}</Text>
						</Group>
						<div className="grow" />
						{isAuthenticated ? (
							<>
								<NotificationPopover
									unreadCount={page.props.unreadNotificationsCount}
								/>
								<Button
									component={Link}
									href={routes.logout().url}
									method="post"
									variant="transparent"
									color="red"
								>
									Logout
								</Button>
							</>
						) : (
							<>
								<Button
									component={Link}
									href={routes.login().url}
									method="get"
									variant="transparent"
									visibleFrom={navbarBreakpoint}
								>
									Login
								</Button>
								<Button
									component={Link}
									href={routes.register().url}
									method="get"
									visibleFrom={navbarBreakpoint}
								>
									Create an account
								</Button>
							</>
						)}
					</Group>
				</AppShell.Header>

				<AppShell.Navbar px="md">
					{isAuthenticated ? (
						<ScrollArea py="md">
							<SidebarLink href={routes.dashboard().url} label="Dashboard" />
							<SidebarLink
								href={routes.settings().url}
								label="Settings"
								rightSection={
									needsSettingsAttention ? (
										<span
											className="size-2 rounded-full bg-yellow-500"
											role="img"
											aria-label="Account needs attention"
											data-test="settings-attention"
										/>
									) : null
								}
							/>

							<Group justify="space-between" mt="lg">
								<Title order={6}>Projects</Title>
								<ActionIcon
									variant="transparent"
									aria-label="Create project"
									onClick={openCreateProjectModal}
								>
									<PlusIcon />
								</ActionIcon>
							</Group>

							{page.props.projects.map((project: Project) => (
								<ProjectOptionsMenu
									key={project.id}
									project={project}
									contextMenu
								>
									<div>
										<SidebarLink
											href={projectRoutes.show(project.id).url}
											label={project.title}
										/>
									</div>
								</ProjectOptionsMenu>
							))}
						</ScrollArea>
					) : (
						<>
							<SidebarLink href={routes.login().url} label="Login" />
							<SidebarLink
								href={routes.register().url}
								label="Create an account"
							/>
						</>
					)}
				</AppShell.Navbar>

				<AppShell.Main className="grid grid-cols-[minmax(0,1fr)] bg-gray-100">
					<Container className="grid grid-cols-[minmax(0,1fr)] w-full">
						{children}
					</Container>
				</AppShell.Main>
			</AppShell>

			{isAuthenticated && (
				<ProjectDetailsModal
					opened={createProjectModalOpened}
					onClose={closeCreateProjectModal}
				/>
			)}
		</>
	);
}
