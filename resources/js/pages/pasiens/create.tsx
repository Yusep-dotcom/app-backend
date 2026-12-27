import { FormEvent } from "react";
import { Head, Link, useForm } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

export default function PasienCreate() {
    const { data, setData, post, processing, errors } = useForm({
        name: "",
        email: "",
        password: "",
        nik: "",
        tanggal_lahir: "",
        jenis_kelamin: "Laki-laki",
        alamat: "",
        no_telepon: "",
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post("/pasiens");
    };

    return (
        <>
            <Head title="Tambah Pasien" />
            <div className="p-4">
                <Card className="max-w-lg">
                    <CardHeader>
                        <CardTitle>Tambah Pasien</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="space-y-2">
                                <Label>NIK (16 Digit)</Label>
                                <Input
                                    maxLength={16}
                                    placeholder="3207xxxxxxxxxxxx"
                                    value={data.nik}
                                    onChange={(e) =>
                                        setData("nik", e.target.value)
                                    }
                                />
                                {errors.nik && (
                                    <p className="text-sm text-red-600">
                                        {errors.nik}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>Nama Lengkap</Label>
                                <Input
                                    value={data.name}
                                    onChange={(e) =>
                                        setData("name", e.target.value)
                                    }
                                />
                                {errors.name && (
                                    <p className="text-sm text-red-600">
                                        {errors.name}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>Email Akun</Label>
                                <Input
                                    type="email"
                                    value={data.email}
                                    onChange={(e) =>
                                        setData("email", e.target.value)
                                    }
                                />
                                {errors.email && (
                                    <p className="text-sm text-red-600">
                                        {errors.email}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>Password Akun</Label>
                                <Input
                                    type="password"
                                    value={data.password}
                                    onChange={(e) =>
                                        setData("password", e.target.value)
                                    }
                                />
                                {errors.password && (
                                    <p className="text-sm text-red-600">
                                        {errors.password}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>Tanggal Lahir</Label>
                                <Input
                                    type="date"
                                    value={data.tanggal_lahir}
                                    onChange={(e) =>
                                        setData("tanggal_lahir", e.target.value)
                                    }
                                />
                                {errors.tanggal_lahir && (
                                    <p className="text-sm text-red-600">
                                        {errors.tanggal_lahir}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>Jenis Kelamin</Label>
                                <Select
                                    value={data.jenis_kelamin}
                                    onValueChange={(value) =>
                                        setData("jenis_kelamin", value)
                                    }
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="Laki-laki">
                                            Laki-laki
                                        </SelectItem>
                                        <SelectItem value="Perempuan">
                                            Perempuan
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                {errors.jenis_kelamin && (
                                    <p className="text-sm text-red-600">
                                        {errors.jenis_kelamin}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>No. Telepon</Label>
                                <Input
                                    placeholder="08xxxxxxxxxx"
                                    value={data.no_telepon}
                                    onChange={(e) =>
                                        setData("no_telepon", e.target.value)
                                    }
                                />
                                {errors.no_telepon && (
                                    <p className="text-sm text-red-600">
                                        {errors.no_telepon}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>Alamat</Label>
                                <Input
                                    value={data.alamat}
                                    onChange={(e) =>
                                        setData("alamat", e.target.value)
                                    }
                                />
                                {errors.alamat && (
                                    <p className="text-sm text-red-600">
                                        {errors.alamat}
                                    </p>
                                )}
                            </div>

                            <div className="flex gap-2">
                                <Button asChild type="button" variant="outline">
                                    <Link href="/pasiens">Kembali</Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    Simpan
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

PasienCreate.layout = {
    breadcrumbs: [
        { title: "Data Pasien", href: "/pasiens" },
        { title: "Tambah Pasien", href: "/pasiens/create" },
    ],
};
