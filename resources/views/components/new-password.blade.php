@props(['optional'=>false])
<label>Nova senha {{ $optional ? '(opcional)' : '' }}
    <input type="password" name="password" minlength="6" maxlength="72" autocomplete="new-password" @required(!$optional)>
    <span class="mt-1 block text-xs font-normal text-muted">Use de 6 a 72 caracteres. {{ $optional ? 'Deixe em branco para manter a senha.' : '' }}</span>
</label>
<label>Confirme a nova senha<input type="password" name="password_confirmation" autocomplete="new-password" @required(!$optional)></label>
