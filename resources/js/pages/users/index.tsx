import { Head, Link, router, usePage } from "@inertiajs/react";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import { useState } from "react";
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from "@/components/ui/alert-dialog";
import DeleteButton from "@/components/delete-user-button";
import DeleteUserButton from "@/components/delete-user-button";

type User = {
    id: number;
    name: string;
    email: string;
    role: string;
    e_url: string;
    d_url: string;
};
interface Props {
    users: {
        data: User[];
    };
    filters: {
        search: string;
    };
    c_url: string;
}

export default function UserIndex({ users, filters, c_url }: Props) {
    const [search, setSearch] = useState(filters.search ?? "");
    const { flash } = usePage().props as any;
    const handleDelete = (userId: number) => {
        router.delete(`/users/${userId}`);
    };
    {
        flash.error && <div>{flash.error}</div>;
    }

    return (
        <>
            <Head title="Users Management" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="relative min-h-screen flex-1 overflow-hidden rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border">
                    {/* Pesan sukses */}
                    {flash?.success && (
                        <div className="m-4 rounded border border-green-300 bg-green-50 p-3 text-green-800">
                            {flash.success}
                        </div>
                    )}

                    {/* Toolbar: search di kiri, tombol di kanan */}
                    <div className="flex items-center justify-between gap-2 p-4">
                        <Input
                            className="max-w-sm"
                            placeholder="Cari User"
                            value={search}
                            onChange={(e) => {
                                const value = e.target.value;
                                setSearch(value);
                                router.get(
                                    "/users",
                                    { search: value },
                                    { preserveState: true, replace: true },
                                );
                            }}
                        />

                        <Button asChild>
                            <Link href="/users/create">Tambah User</Link>
                        </Button>
                    </div>

                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>ID</TableHead>
                                <TableHead>Nama</TableHead>
                                <TableHead>Email</TableHead>
                                <TableHead>Role</TableHead>
                                <TableHead>Aksi</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {users.data.map((user) => (
                                <TableRow key={user.id}>
                                    <TableCell>{user.id}</TableCell>
                                    <TableCell>{user.name}</TableCell>
                                    <TableCell>{user.email}</TableCell>
                                    <TableCell>{user.role}</TableCell>

                                    <TableCell className="flex gap-2">
                                        <Button
                                            asChild
                                            variant="outline"
                                            size="sm"
                                        >
                                            <Link
                                                href={`/users/${user.id}/edit`}
                                            >
                                                Edit
                                            </Link>
                                            </Button>

                                        {user.role !== "admin" && (
                                            <DeleteUserButton
                                                 userId={user.id}
                                            />
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
            </div>
        </>
    );
}

UserIndex.layout = {
    breadcrumbs: [
        {
            title: "User Management",
            href: "/users",
        },
    ],
};
