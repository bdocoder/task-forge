export function formatDate(value: string | null): string {
	return value
		? new Intl.DateTimeFormat(undefined, { dateStyle: "medium" }).format(
				new Date(value),
			)
		: "—";
}
