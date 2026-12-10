import { Form, usePage } from "@inertiajs/react";
import { Button, Modal, Stack, Textarea, TextInput } from "@mantine/core";
import projectRoutes from "@/wayfinder/routes/project";
import type { App } from "@/wayfinder/types";

export default function ProjectDetailsModal({
	opened,
	onClose,
	project,
}: {
	opened: boolean;
	onClose: () => void;
	project?: App.Models.Project;
}) {
	const {
		props: { projectValidation },
	} = usePage<{
		projectValidation: {
			titleMinLength: number;
			titleMaxLength: number;
			descriptionMaxLength: number;
		};
	}>();
	const action = project
		? projectRoutes.update(project.id)
		: projectRoutes.store();

	return (
		<Modal
			opened={opened}
			onClose={onClose}
			title={project ? "Edit project" : "New Project"}
		>
			<Form action={action.url} method={action.method} onSuccess={onClose}>
				{({ errors, processing }) => (
					<Stack>
						<TextInput
							name="title"
							label="Title"
							defaultValue={project?.title ?? ""}
							error={errors.title}
							minLength={projectValidation.titleMinLength}
							maxLength={projectValidation.titleMaxLength}
						/>
						<Textarea
							name="description"
							label="Description"
							defaultValue={project?.description ?? ""}
							error={errors.description}
							autosize
							minRows={3}
							maxLength={projectValidation.descriptionMaxLength}
						/>
						<Button type="submit" loading={processing}>
							{project ? "Save changes" : "Create"}
						</Button>
					</Stack>
				)}
			</Form>
		</Modal>
	);
}
