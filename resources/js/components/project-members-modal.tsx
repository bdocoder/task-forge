import { Form, router, useHttp, usePage } from "@inertiajs/react";
import {
	Button,
	Divider,
	Group,
	Loader,
	Modal,
	Stack,
	Text,
	TextInput,
} from "@mantine/core";
import { notifications } from "@mantine/notifications";
import { useCallback, useEffect, useState } from "react";
import * as projectMemberController from "@/wayfinder/App/Http/Controllers/ProjectMemberController";
import invitationRoutes from "@/wayfinder/routes/invitation";
import { App } from "@/wayfinder/types";

import Project = App.Models.Project;

type ProjectMember = {
	id: number;
	name: string;
	email: string;
	joinedAt: string;
};

type ProjectMembersResponse = {
	members: ProjectMember[];
	canRemove: boolean;
};

export default function ProjectMembersModal({
	opened,
	onClose,
	canInvite,
	project,
}: {
	opened: boolean;
	onClose: () => void;
	canInvite: boolean;
	project: Project;
}) {
	const {
		props: { user: currentUser },
	} = usePage();
	const [loadFailed, setLoadFailed] = useState(false);
	const [removing, setRemoving] = useState(false);
	const [memberToRemove, setMemberToRemove] = useState<ProjectMember | null>(
		null,
	);
	const membersRequest = useHttp<Record<string, never>, ProjectMembersResponse>(
		{},
	);
	const { get, processing, response } = membersRequest;

	const loadMembers = useCallback(() => {
		setLoadFailed(false);
		void get(projectMemberController.index({ project: project.id }).url, {
			onHttpException: (error) => {
				setLoadFailed(true);
				notifications.show({
					message: `Could not load project members (${error.status}).`,
					color: "red",
				});
			},
			onNetworkError: (error) => {
				setLoadFailed(true);
				notifications.show({
					message: `Could not load project members: ${error.message}`,
					color: "red",
				});
			},
		});
	}, [get, project.id]);

	useEffect(() => {
		if (opened) {
			loadMembers();
		}
	}, [loadMembers, opened]);

	const removeMember = () => {
		if (memberToRemove === null || processing || removing) {
			return;
		}

		router.delete(
			projectMemberController.destroy({
				project: project.id,
				user: memberToRemove.id,
			}).url,
			{
				onStart: () => setRemoving(true),
				onSuccess: () => {
					setMemberToRemove(null);
					loadMembers();
				},
				onFinish: () => setRemoving(false),
			},
		);
	};

	return (
		<>
			<Modal
				opened={opened}
				onClose={() => {
					setMemberToRemove(null);
					onClose();
				}}
				title="Project members"
			>
				<Stack gap="md">
					{canInvite && (
						<>
							<Text fw={600}>Invite other users</Text>
							<Form
								action={invitationRoutes.store(project.id)}
								method="post"
								onSuccess={onClose}
							>
								{({ errors }) => (
									<Stack>
										<TextInput
											name="email"
											label="Email"
											error={errors.email}
											data-test="email"
										/>
										<Button type="submit" data-test="continue">
											Invite
										</Button>
									</Stack>
								)}
							</Form>
							<Divider />
						</>
					)}
					<Text fw={600}>Members</Text>
					{processing && response === null ? (
						<Loader size="sm" />
					) : response === null ? (
						loadFailed ? (
							<Button onClick={loadMembers}>
								Retry loading project members
							</Button>
						) : null
					) : response.members.length === 0 ? (
						<Text>No project members.</Text>
					) : (
						<Stack gap="md">
							{response.members.map((member) => (
								<Group
									key={member.id}
									align="start"
									justify="space-between"
									wrap="nowrap"
								>
									<Stack gap={0} style={{ minWidth: 0 }}>
										<Text fw={member.id === currentUser?.id ? 700 : undefined}>
											{member.name}
											{member.id === project.owner_id ? " (Owner)" : ""}
										</Text>
										<Text
											size="sm"
											c="dimmed"
											style={{ overflowWrap: "anywhere" }}
										>
											{member.email}
										</Text>
										<Text size="sm" c="dimmed">
											Joined {new Date(member.joinedAt).toLocaleDateString()}
										</Text>
									</Stack>
									{response.canRemove && member.id !== project.owner_id && (
										<Button
											color="red"
											variant="transparent"
											data-test={`remove-project-member-${member.id}`}
											disabled={processing || removing}
											onClick={() => setMemberToRemove(member)}
										>
											Remove
										</Button>
									)}
								</Group>
							))}
						</Stack>
					)}
				</Stack>
			</Modal>

			<Modal
				opened={memberToRemove !== null}
				onClose={() => setMemberToRemove(null)}
				title="Remove project member"
			>
				<Stack>
					<Text>
						Are you sure you want to remove {memberToRemove?.name} from this
						project?
					</Text>
					<Button
						color="red"
						data-test="confirm-remove-project-member"
						disabled={processing || removing}
						onClick={removeMember}
					>
						Remove member
					</Button>
				</Stack>
			</Modal>
		</>
	);
}
