import { Form, Head, Link, usePage } from "@inertiajs/react";
import {
	Anchor,
	Button,
	Center,
	Container,
	Paper,
	Stack,
	Text,
	TextInput,
	Title,
} from "@mantine/core";
import routes from "@/wayfinder/routes";
import passwordRoutes from "@/wayfinder/routes/password";
import type { Inertia } from "@/wayfinder/types";

export default function ForgotPasswordPage() {
	const {
		props: { flash },
	} = usePage<Inertia.SharedData>();

	return (
		<Center className="grow">
			<Head title="Forgot password" />
			<Container className="w-full" py="lg" size={420}>
				<Stack>
					<Stack gap={4} ta="center">
						<Title>Forgot your password?</Title>
						<Text c="dimmed" size="sm">
							Enter your email address and we will send a reset link if an
							account is associated with it.
						</Text>
					</Stack>
					<Paper w="100%" p="lg" withBorder shadow="md">
						{flash.success && (
							<Text c="green" mb="md" size="sm">
								{flash.success}
							</Text>
						)}
						<Form {...passwordRoutes.email.form()}>
							{({ errors, processing }) => (
								<Stack>
									<TextInput
										name="email"
										label="Email"
										type="email"
										error={errors.email}
										data-test="email"
									/>
									<Button
										type="submit"
										disabled={processing}
										data-test="send-reset-link"
									>
										Send password reset link
									</Button>
									<Anchor
										component={Link}
										href={routes.login().url}
										size="xs"
										ta="center"
									>
										Back to login
									</Anchor>
								</Stack>
							)}
						</Form>
					</Paper>
				</Stack>
			</Container>
		</Center>
	);
}
