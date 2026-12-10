import { router } from "@inertiajs/react";
import {
	Button,
	Group,
	Popover,
	Select,
	Stack,
	Text,
	TextInput,
	Title,
} from "@mantine/core";
import { FunnelIcon, PlusIcon } from "@phosphor-icons/react";
import { type FormEvent, useEffect, useState } from "react";
import type { TicketMemberOption } from "@/lib/project/ticket-members";
import { statusOptions, typeOptions } from "@/lib/project/ticket-options";
import type {
	PaginatedTickets,
	TicketFilterValues,
	TicketRow,
} from "@/lib/project/ticket-types";
import ticketRoutes from "@/wayfinder/routes/ticket";
import TicketTable from "./ticket-table";

type TicketFiltersProps = {
	projectId: number;
	tickets: PaginatedTickets;
	filters: TicketFilterValues;
	memberOptions: TicketMemberOption[];
	perPageOptions: number[];
	openTicket: (ticket: TicketRow) => void;
	onCreateTicket: () => void;
};

export default function TicketFilters({
	projectId,
	tickets,
	filters,
	memberOptions,
	perPageOptions,
	openTicket,
	onCreateTicket,
}: TicketFiltersProps) {
	const [search, setSearch] = useState(filters.search);
	const [status, setStatus] = useState(filters.status);
	const [type, setType] = useState(filters.type);
	const [assigneeId, setAssigneeId] = useState(filters.assignee_id);
	const [filtersOpened, setFiltersOpened] = useState(false);
	useEffect(() => {
		setSearch(filters.search);
		setStatus(filters.status);
		setType(filters.type);
		setAssigneeId(filters.assignee_id);
	}, [filters]);

	const filterValues: TicketFilterValues = {
		search,
		status,
		type,
		assignee_id: assigneeId,
		per_page: filters.per_page,
	};
	const hasActiveFilters =
		filters.search !== "" ||
		filters.status !== "" ||
		filters.type !== "" ||
		filters.assignee_id !== "";

	const visitTickets = (appliedFilters: TicketFilterValues, page = 1) => {
		router.get(
			ticketRoutes.index(projectId).url,
			{
				search: appliedFilters.search || undefined,
				status: appliedFilters.status || undefined,
				type: appliedFilters.type || undefined,
				assignee_id: appliedFilters.assignee_id || undefined,
				per_page: appliedFilters.per_page,
				page,
			},
			{ preserveScroll: true, preserveState: true },
		);
	};

	const applyFilters = (event: FormEvent<HTMLFormElement>) => {
		event.preventDefault();
		setFiltersOpened(false);
		visitTickets(filterValues);
	};

	const clearFilters = () => {
		setSearch("");
		setStatus("");
		setType("");
		setAssigneeId("");
		setFiltersOpened(false);
		router.get(
			ticketRoutes.index(projectId).url,
			{},
			{
				preserveScroll: true,
				preserveState: true,
			},
		);
	};

	return (
		<Stack gap="md">
			<Group justify="space-between" wrap="wrap">
				<Title order={2}>Tickets</Title>
				<Group gap="xs">
					{tickets.total > 0 && (
						<Popover
							opened={filtersOpened}
							onChange={setFiltersOpened}
							position="bottom-end"
							shadow="md"
							trapFocus
							withArrow
							width={360}
						>
							<Popover.Target>
								<Button
									variant="default"
									leftSection={<FunnelIcon />}
									onClick={() => setFiltersOpened((opened) => !opened)}
								>
									Filters
								</Button>
							</Popover.Target>
							<Popover.Dropdown>
								<form onSubmit={applyFilters}>
									<Stack>
										<TextInput
											label="Search title"
											placeholder="Search tickets"
											value={search}
											onChange={(event) => setSearch(event.currentTarget.value)}
										/>
										<Select
											clearable
											data={statusOptions}
											label="Status"
											value={status || null}
											onChange={(value) =>
												setStatus(
													statusOptions.find((option) => option.value === value)
														?.value ?? "",
												)
											}
										/>
										<Select
											clearable
											data={typeOptions}
											label="Type"
											value={type || null}
											onChange={(value) =>
												setType(
													typeOptions.find((option) => option.value === value)
														?.value ?? "",
												)
											}
										/>
										<Select
											clearable
											data={memberOptions}
											label="Assignee"
											value={assigneeId || null}
											onChange={(value) => setAssigneeId(value ?? "")}
										/>
										<Group justify="space-between">
											<Button
												onClick={clearFilters}
												type="button"
												variant="default"
											>
												Clear filters
											</Button>
											<Button type="submit">Apply filters</Button>
										</Group>
									</Stack>
								</form>
							</Popover.Dropdown>
						</Popover>
					)}
					<Button
						data-test="create-ticket"
						leftSection={<PlusIcon />}
						onClick={onCreateTicket}
					>
						New ticket
					</Button>
				</Group>
			</Group>

			{tickets.total === 0 ? (
				<Stack align="start" gap="xs">
					<Text c="dimmed">No tickets found.</Text>
					{hasActiveFilters && (
						<Button onClick={clearFilters} variant="subtle">
							Clear filters
						</Button>
					)}
				</Stack>
			) : (
				<TicketTable
					tickets={tickets}
					filters={filters}
					visitTickets={visitTickets}
					openTicket={openTicket}
					perPageOptions={perPageOptions}
				/>
			)}
		</Stack>
	);
}
