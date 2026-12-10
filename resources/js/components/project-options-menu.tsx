import { router, useHttp } from "@inertiajs/react";
import { Button, Loader, Menu, Modal, Stack, Text } from "@mantine/core";
import { notifications } from "@mantine/notifications";
import { type ReactNode, useState } from "react";
import ProjectDetailsModal from "@/components/project-details-modal";
import ProjectMembersModal from "@/components/project-members-modal";
import projectRoutes from "@/wayfinder/routes/project";
import { App } from "@/wayfinder/types";

import Project = App.Models.Project;

type ProjectPermissions = {
	invite: boolean;
	edit: boolean;
	delete: boolean;
};

export default function ProjectOptionsMenu({
	children,
	contextMenu = false,
	project,
}: {
	children: ReactNode;
	contextMenu?: boolean;
	project: Project;
}) {
	const [editModalOpened, setEditModalOpened] = useState(false);
	const [membersModalOpened, setMembersModalOpened] = useState(false);
	const [deleteModalOpened, setDeleteModalOpened] = useState(false);
	const [permissionLoadFailed, setPermissionLoadFailed] = useState(false);
	const [deleting, setDeleting] = useState(false);
	const permissionsRequest = useHttp<Record<string, never>, ProjectPermissions>(
		{},
	);
	const { get, processing, response: permissions } = permissionsRequest;

	const loadPermissions = () => {
		if (permissions !== null || processing) {
			return;
		}

		setPermissionLoadFailed(false);
		void get(projectRoutes.permissions(project.id).url, {
			onHttpException: (response) => {
				setPermissionLoadFailed(true);
				notifications.show({
					message: `Could not load project options (${response.status}).`,
					color: "red",
				});
			},
			onNetworkError: (error) => {
				setPermissionLoadFailed(true);
				notifications.show({
					message: `Could not load project options: ${error.message}`,
					color: "red",
				});
			},
		});
	};

	const copyProjectUrl = async () => {
		try {
			const projectUrl = new URL(
				projectRoutes.show(project.id).url,
				window.location.origin,
			).toString();
			await navigator.clipboard.writeText(projectUrl);
			notifications.show({ message: "Project URL copied.", color: "green" });
		} catch (error) {
			const message =
				error instanceof Error ? error.message : "Clipboard access failed.";
			notifications.show({
				message: `Could not copy project URL: ${message}`,
				color: "red",
			});
		}
	};

	const confirmDelete = () => {
		router.delete(projectRoutes.destroy(project.id).url, {
			onStart: () => setDeleting(true),
			onSuccess: () => setDeleteModalOpened(false),
			onFinish: () => setDeleting(false),
		});
	};

	return (
		<>
			<Menu onOpen={loadPermissions}>
				{contextMenu ? (
					<Menu.ContextMenu>{children}</Menu.ContextMenu>
				) : (
					<Menu.Target>{children}</Menu.Target>
				)}
				<Menu.Dropdown>
					{processing || permissions === null ? (
						permissionLoadFailed ? (
							<Menu.Item onClick={loadPermissions}>
								Retry loading project options
							</Menu.Item>
						) : (
							<Menu.Item disabled leftSection={<Loader size="xs" />}>
								Loading project options
							</Menu.Item>
						)
					) : (
						<>
							<Menu.Item
								data-test="members"
								onClick={() => setMembersModalOpened(true)}
							>
								Members
							</Menu.Item>
							<Menu.Item data-test="copy-project-url" onClick={copyProjectUrl}>
								Copy project URL
							</Menu.Item>
							{permissions.edit && (
								<Menu.Item
									data-test="edit-project"
									onClick={() => setEditModalOpened(true)}
								>
									Edit project
								</Menu.Item>
							)}
							{permissions.delete && (
								<Menu.Item
									color="red"
									data-test="delete-project"
									onClick={() => setDeleteModalOpened(true)}
								>
									Delete project
								</Menu.Item>
							)}
						</>
					)}
				</Menu.Dropdown>
			</Menu>

			{permissions?.edit && (
				<ProjectDetailsModal
					opened={editModalOpened}
					onClose={() => setEditModalOpened(false)}
					project={project}
				/>
			)}

			<ProjectMembersModal
				opened={membersModalOpened}
				onClose={() => setMembersModalOpened(false)}
				canInvite={permissions?.invite ?? false}
				project={project}
			/>

			<Modal
				opened={deleteModalOpened}
				onClose={() => setDeleteModalOpened(false)}
				title="Delete project"
			>
				<Stack>
					<Text>Are you sure you want to delete “{project.title}”?</Text>
					<Button
						color="red"
						data-test="confirm-delete-project"
						disabled={deleting}
						onClick={confirmDelete}
					>
						Delete project
					</Button>
				</Stack>
			</Modal>
		</>
	);
}
