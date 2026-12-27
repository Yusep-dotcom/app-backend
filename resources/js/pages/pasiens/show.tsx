import { Head, Link, usePage } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

interface Props {
    pasien: {
        id: number;
        user_id: number;
        name: string;
        email: string;
        nik: string;
        tanggal_lahir: string;
        jenis_kelamin: string;
        alamat: string;
        no_telepon: string;
    };
}

interface PageProps {
    auth?: {
        user?: {
            role?: string;
        };
    };
    [key: string]: unknown;
}

export default function PasienShow({ pasien }: Props) {
    const { auth } = usePage<PageProps>().props;
    const currentUserRole = auth?.user?.role;

    const canEdit =
        currentUserRole === "administrator" ||
        currentUserRole === "petugas_medis";

    return (
        <>
            <Head title={`Detail Pasien - ${pasien.name}`} />
            <div className="p-4">
                <Card className="max-w-lg">
                    <CardHeader>
                        <CardTitle>Detail Profil Pasien</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="grid grid-cols-3 gap-2 text-sm">
                            <span className="text-muted-foreground">NIK</span>
                            <span className="col-span-2 font-mono font-medium">
                                {pasien.nik}
                            </span>

                            <span className="text-muted-foreground">
                                Nama Lengkap
                            </span>
                            <span className="col-span-2 font-medium">
                                {pasien.name}
                            </span>

                            <span className="text-muted-foreground">Email</span>
                            <span className="col-span-2">{pasien.email}</span>

                            <span className="text-muted-foreground">
                                Jenis Kelamin
                            </span>
                            <span className="col-span-2">
                                {pasien.jenis_kelamin}
                            </span>

                            <span className="text-muted-foreground">
                                Tanggal Lahir
                            </span>
                            <span className="col-span-2">
                                {pasien.tanggal_lahir}
                            </span>

                            <span className="text-muted-foreground">
                                No. Telepon
                            </span>
                            <span className="col-span-2">
                                {pasien.no_telepon}
                            </span>

                            <span className="text-muted-foreground">
                                Alamat
                            </span>
                            <span className="col-span-2">{pasien.alamat}</span>
                        </div>

                        <div className="flex gap-2 pt-2">
                            {currentUserRole !== "pasien" && (
                                <Button asChild type="button" variant="outline">
                                    <Link href="/pasiens">Kembali</Link>
                                </Button>
                            )}
                            {canEdit && (
                                <Button asChild>
                                    <Link href={`/pasiens/${pasien.id}/edit`}>
                                        Edit Data
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

PasienShow.layout = {
    breadcrumbs: [
        { title: "Data Pasien", href: "/pasiens" },
        { title: "Detail Pasien", href: "#" },
    ],
};
