import { Form, Head, Link, usePage } from "@inertiajs/react";
import {
	Anchor,
	Button,
	Center,
	Container,
	Group,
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

type AuthPageProps = {
	type: "register" | "login";
};

export default function AuthPage({ type }: AuthPageProps) {
	const isRegister = type === "register";
	const {
		props: { flash },
	} = usePage<Inertia.SharedData>();

	return (
		<Center className="grow">
			<Head title={isRegister ? "Register" : "Login"} />
			<Container className="w-full" py="lg" size={420}>
				<Stack>
					<Stack gap={4} ta="center">
						<Title>
							{isRegister ? "Create an account" : "Log in to your account"}
						</Title>
						<Text c="dimmed" size="sm">
							{isRegister
								? "Enter your details to create your account."
								: "Welcome back. Enter your details to continue."}
						</Text>
					</Stack>
					<Paper w="100%" p="lg" withBorder shadow="md">
						{flash.success && (
							<Text c="green" mb="md" size="sm">
								{flash.success}
							</Text>
						)}
						<Form method="post" action={isRegister ? "/register" : "/login"}>
							{({ errors }) => (
								<Stack>
									{isRegister && (
										<TextInput
											name="name"
											label="Name"
											error={errors.name}
											data-test="name"
										/>
									)}
									<TextInput
										name="email"
										label="Email"
										type="email"
										error={errors.email}
										data-test="email"
									/>
									<PasswordInput
										name="password"
										label="Password"
										error={errors.password}
										data-test="password"
									/>
									{isRegister && (
										<PasswordInput
											name="password_confirmation"
											label="Confirm password"
											error={errors.password_confirmation}
											data-test="password-confirmation"
										/>
									)}
									<Group gap="sm" justify="space-between" wrap="wrap">
										{!isRegister && (
											<Anchor
												component={Link}
												href={passwordRoutes.request().url}
												variant="transparent"
												size="xs"
												data-test="forgot-password"
											>
												Forgot your password?
											</Anchor>
										)}
										<Anchor
											component={Link}
											href={
												isRegister ? routes.login().url : routes.register().url
											}
											variant="transparent"
											size="xs"
											ta="center"
										>
											{isRegister
												? "Have an account? Login instead"
												: "Need an account? Register instead"}
										</Anchor>
										<Button type="submit" data-test="continue">
											Continue
										</Button>
									</Group>
								</Stack>
							)}
						</Form>
						<Stack gap="xs" align="center" mt="md">
							<Button
								component={Link}
								href="/quick-login"
								method="post"
								as="button"
								variant="light"
								fullWidth
								data-test="quick-login"
							>
								Continue as an anonymous user
							</Button>
							<Text size="xs" c="dimmed" ta="center">
								This creates a temporary account with a sample project. Please
								remember to change your name, email, and password.
							</Text>
						</Stack>
					</Paper>
				</Stack>
			</Container>
		</Center>
	);
}
