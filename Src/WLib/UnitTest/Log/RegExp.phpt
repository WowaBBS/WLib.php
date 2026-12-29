<?
NameSpace WLib\UnitTest\Log;

$Loader->Load_Interface('/Debug/Custom');

Class T_RegExp Implements \WLib\Debug\I_Custom
{
  Var $Pattern  ='';
  Var $Source   ='';
  Var $Modifiers='';

  Function __Construct(String $Pattern)
  {
    $this->Pattern=$Pattern;
    $this->_Parse();
  }

  Protected Function _Parse():Void
  {
    $Pattern=$this->Pattern;
    $Len=StrLen($Pattern);
    If($Len<2)
      Throw New \InvalidArgumentException('Invalid regular expression: '.$Pattern);

    $Delimiter=$Pattern[0];
    If(CType_Alnum($Delimiter) || $Delimiter==='\\' || CType_Space($Delimiter))
      Throw New \InvalidArgumentException('Invalid regular expression delimiter: '.$Pattern);

    $Pos=False;
    For($i=$Len-1;$i>0;$i--)
    {
      If($Pattern[$i]!==$Delimiter)
        Continue;
      $Back=0;
      For($j=$i-1;$j>0 && $Pattern[$j]==='\\';$j--)
        $Back++;
      If($Back%2===0)
      {
        $Pos=$i;
        Break;
      }
    }

    If($Pos===False)
      Throw New \InvalidArgumentException('Invalid regular expression: '.$Pattern);

    $this->Source   =SubStr($Pattern, 1, $Pos-1);
    $this->Modifiers=SubStr($Pattern, $Pos+1);
  }

  Function GetInlinePattern():String
  {
    If($this->Modifiers==='')
      Return $this->Source;
    $Allowed='imsxUJ';
    For($i=0;$i<StrLen($this->Modifiers);$i++)
      If(StrPos($Allowed, $this->Modifiers[$i])===False)
        Return '(?:'.$this->Source.')';
    Return '(?'.$this->Modifiers.':'.$this->Source.')';
  }

  Function Debug_Write(\WLib\Log\C_Format $To)
  {
    If($To InstanceOf C_Format && $To->EnableRegExp)
      $To->WriteRegExp($this);
    Else
      $To->Write('RegExp(', $this->Pattern, ')');
  }
}
?>
