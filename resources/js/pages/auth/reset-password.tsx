import { Form, Head, Link, usePage } from "@inertiajs/react";
import {
	Anchor,
	Button,
	Center,
	Container,
	Paper,
	PasswordInput,
	Stack,
	Text,
	TextInput,
	Title,
} from "@mantine/core";
import routes from "@/wayfinder/routes";
import passwordRoutes from "@/wayfinder/routes/password";
import type { Inertia } from "@/wayfinder/types";

type ResetPasswordPageProps = {
	email: string;
	token: string;
};

export default function ResetPasswordPage({
	email,
	token,
}: ResetPasswordPageProps) {
	const {
		props: { flash },
	} = usePage<Inertia.SharedData>();

	return (
		<Center className="grow">
			<Head title="Reset password" />
			<Container className="w-full" py="lg" size={420}>
				<Stack>
					<Stack gap={4} ta="center">
						<Title>Reset your password</Title>
						<Text c="dimmed" size="sm">
							Choose a new password for your account.
						</Text>
					</Stack>
					<Paper w="100%" p="lg" withBorder shadow="md">
						{flash.success && (
							<Text c="green" mb="md" size="sm">
								{flash.success}
							</Text>
						)}
						<Form {...passwordRoutes.store.form()}>
							{({ errors, processing }) => (
								<Stack>
									<input type="hidden" name="token" value={token} />
									<TextInput
										name="email"
										label="Email"
										type="email"
										defaultValue={email}
										error={errors.email}
										data-test="email"
									/>
									<PasswordInput
										name="password"
										label="New password"
										error={errors.password}
										data-test="password"
									/>
									<PasswordInput
										name="password_confirmation"
										label="Confirm new password"
										error={errors.password_confirmation}
										data-test="password-confirmation"
									/>
									<Button
										type="submit"
										disabled={processing}
										data-test="continue"
									>
										Reset password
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
